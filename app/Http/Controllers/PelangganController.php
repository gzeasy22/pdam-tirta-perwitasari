<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\Pelanggan;

class PelangganController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'digits:16', 'unique:pelanggans,nik'],
            'no_kk' => ['required', 'digits:16'],
            'no_hp' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'alamat_lengkap' => ['required', 'string', 'max:2000'],
            'rt' => ['required', 'digits_between:1,3'],
            'rw' => ['required', 'digits_between:1,3'],
            'kelurahan' => ['required', 'string', 'max:255'],
            'cabang_id' => ['required', 'integer', 'exists:cabangs,id'],
            'koordinat_map' => ['nullable', 'string', 'max:255'],
            'peruntukan' => ['required', 'in:Rumah Tangga,Niaga,Sosial,Instansi'],
            'status_kepemilikan' => ['required', 'in:Milik Sendiri,Sewa / Kontrak'],
            'foto_ktp' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'foto_kk' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'foto_rumah' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:4096'],
            'foto_selfie_ktp' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'nik.digits' => 'NIK harus berjumlah tepat 16 digit.',
            'nik.unique' => 'NIK tersebut sudah pernah didaftarkan.',
            'no_kk.digits' => 'Nomor KK harus berjumlah tepat 16 digit.',
            'cabang_id.exists' => 'Cabang yang dipilih tidak ditemukan.',
            'foto_selfie_ktp.required' => 'Foto selfie memegang KTP wajib diunggah.',
        ]);

        $storedFiles = [];

        try {
            foreach (['foto_ktp', 'foto_kk', 'foto_rumah', 'foto_selfie_ktp'] as $field) {
                $storedFiles[$field] = $request->file($field)->store('rahasia/berkas_ktp', 'local');
            }

            $cabang = DB::table('cabangs')->where('id', $validated['cabang_id'])->first();
            abort_unless($cabang, 422, 'Cabang tidak ditemukan.');

            DB::transaction(function () use ($validated, $storedFiles, $cabang): void {
                DB::table('pelanggans')->insert([
                    'nama_lengkap' => $validated['nama_lengkap'],
                    'nik' => $validated['nik'],
                    'no_kk' => $validated['no_kk'],
                    'no_hp' => $validated['no_hp'],
                    'email' => $validated['email'] ?? null,
                    'alamat_lengkap' => $validated['alamat_lengkap'],
                    'rt' => $validated['rt'],
                    'rw' => $validated['rw'],
                    'kelurahan' => $validated['kelurahan'],
                    'kecamatan' => $cabang->nama_cabang,
                    'cabang_id' => $validated['cabang_id'],
                    'koordinat_map' => $validated['koordinat_map'] ?? null,
                    'peruntukan' => $validated['peruntukan'],
                    'status_kepemilikan' => $validated['status_kepemilikan'],
                    'foto_ktp' => $storedFiles['foto_ktp'],
                    'foto_kk' => $storedFiles['foto_kk'],
                    'foto_rumah' => $storedFiles['foto_rumah'],
                    'foto_selfie_ktp' => $storedFiles['foto_selfie_ktp'],
                    'status' => 'Pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete(array_values($storedFiles));
            throw $exception;
        }

        return back()->with('sukses', 'Pendaftaran berhasil dikirim! Tim kami akan segera menghubungi Anda.');
    }

    public function index(Request $request)
    {
        $search = $request->input('search');
        $user = auth()->user(); // Kenali siapa admin yang lagi login sekarang!

        $pelanggans = \App\Models\Pelanggan::query()
            // ==========================================
            // 🛡️ KACAMATA KUDA (FILTER CABANG) DIMULAI!
            // ==========================================
            ->when($user->role !== 'super_admin' && $user->role !== 'kepala_cabang' && $user->cabang_id, function ($query) use ($user) {
                // Kalau BUKAN Super Admin, KUNCI data sesuai cabang adminnya!
                $query->where('cabang_id', $user->cabang_id);
            })
            // ==========================================
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nomor_pelanggan', 'like', "%{$search}%")
                      ->orWhere('nama_lengkap', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(20);

        return view('admin.pelanggan', compact('pelanggans'));
    }

    // 1. Function buat nyetujuin pendaftaran baru (Pending -> Approved)
    public function approve(Request $request, $id)
    {
        $request->validate([
            'nomor_pelanggan' => 'required|string|unique:pelanggans,nomor_pelanggan',
            'sub_golongan' => 'required|string',
        ]);

        // Cari pelanggan, lalu timpa datanya secara paksa (Bypass filter model)
        $pelanggan = Pelanggan::findOrFail($id);

        $pelanggan->update([
            'nomor_pelanggan' => $request->nomor_pelanggan,
            'sub_golongan'    => $request->sub_golongan,
            'status'          => 'Approved',
        ]);

        return back()->with('sukses', 'Pemasangan disetujui! Nomor & Tarif berhasil disimpan.');
    }

    // 2. Function buat revisi/edit kalau admin salah input
    public function update_nomor(Request $request, $id)
    {
        $validated = $request->validate([
            'nomor_pelanggan' => 'required|string',
            'sub_golongan'    => 'required|string',
        ]);

        Pelanggan::findOrFail($id)->update($validated);

        return back()->with(
            'sukses',
            'Revisi Nomor Pelanggan & Tarif berhasil diupdate!'
        );
    }

    // Nampilin halaman form input NIK
    // Nampilin halaman form input NIK
    public function cekStatus(Request $request)
    {
        // 1. Kalau user belum ngetik NIK (Baru buka halaman awal)
        if (!$request->has('nik') || $request->nik == '') {
            return view('cek-pemasangan');
        }

        // 2. Kalau NIK udah di-submit via GET, kita cari di database
        $data = \App\Models\Pelanggan::where('nik', $request->nik)->first();

        // Kalau NIK gak ketemu
        if (!$data) {
            return redirect()->route('cek-pemasangan.index')->with('error', 'Data Pendaftaran tidak ditemukan. Pastikan NIK sudah benar.');
        }

        // 3. Logika Midtrans (Ditambah Biaya Admin 3000)
        if ($data->status_pembayaran_pasang == 'Belum Bayar') {
            \Midtrans\Config::$serverKey = config('services.midtrans.server_key_pasang');
            \Midtrans\Config::$isProduction = (bool) config('services.midtrans.is_production', false);
            \Midtrans\Config::$isSanitized = (bool) config('services.midtrans.is_sanitized', true);
            \Midtrans\Config::$is3ds = (bool) config('services.midtrans.is_3ds', true);

            // Kalau belum punya token, buatin dan simpan
            if (!$data->snap_token_pasang) {
                $orderId = 'RAB-' . $data->id . '-' . time();
                
                // 🚨 LOGIKA PENAMBAHAN BIAYA ADMIN
                $biaya_rab = $data->total_tagihan_pasang;
                $biaya_admin = 3000;
                $total_bayar = $biaya_rab + $biaya_admin;

                $params = [
                    'transaction_details' => [
                        'order_id' => $orderId,
                        'gross_amount' => $total_bayar,
                    ],
                    'item_details' => [
                        [
                            'id' => 'RAB-PASANG-' . $data->id,
                            'price' => $biaya_rab,
                            'quantity' => 1,
                            'name' => 'Biaya RAB Pasang Baru PDAM'
                        ],
                        [
                            'id' => 'ADMIN-FEE',
                            'price' => $biaya_admin,
                            'quantity' => 1,
                            'name' => 'Biaya Layanan Pembayaran'
                        ]
                    ],
                    'customer_details' => [
                        'first_name' => $data->nama_lengkap,
                        'phone' => $data->no_hp,
                    ],
                ];

                $snapToken = \Midtrans\Snap::getSnapToken($params);

                $data->update([
                    'order_id_pasang' => $orderId,
                    'snap_token_pasang' => $snapToken
                ]);
            }
        }

        $snapToken = $data->snap_token_pasang ?? null;
        return view('cek-pemasangan', compact('data', 'snapToken'));
    }

    public function sinkron(Request $request)
    {
        $data = \App\Models\Pelanggan::where('nik', $request->nik)->first();

        if (!$data || !$data->order_id_pasang) return back();

        \Midtrans\Config::$serverKey = config('services.midtrans.server_key_pasang');
        \Midtrans\Config::$isProduction = (bool) config('services.midtrans.is_production', false);

        try {
            $statusMidtrans = \Midtrans\Transaction::status($data->order_id_pasang);

            if ($statusMidtrans->transaction_status == 'settlement' || $statusMidtrans->transaction_status == 'capture') {
                $data->update(['status_pembayaran_pasang' => 'Lunas']);
                // Redirect bawa NIK biar formnya langsung nampil
                return redirect()->route('cek-pemasangan.index', ['nik' => $request->nik])->with('sukses', 'Mantap! Pembayaran Anda sudah Lunas.');
            } elseif ($statusMidtrans->transaction_status == 'expire' || $statusMidtrans->transaction_status == 'cancel') {
                $data->update(['snap_token_pasang' => null, 'order_id_pasang' => null]);
                return redirect()->route('cek-pemasangan.index', ['nik' => $request->nik])->with('error', 'Waktu pembayaran habis. Silakan klik Bayar Sekarang lagi.');
            } else {
                return redirect()->route('cek-pemasangan.index', ['nik' => $request->nik])->with('sukses', 'Status saat ini: Pembayaran masih menunggu (Pending).');
            }
        } catch (\Exception $e) {
            return redirect()->route('cek-pemasangan.index', ['nik' => $request->nik])->with('error', 'Gagal terhubung ke Midtrans.');
        }
    }

    public function batal(Request $request)
    {
        $data = \App\Models\Pelanggan::where('nik', $request->nik)->first();

        if ($data && $data->status_pembayaran_pasang == 'Belum Bayar') {
            // Hapus token lama biar Midtrans bisa nge-generate yang baru
            $data->update(['snap_token_pasang' => null, 'order_id_pasang' => null]);
            return redirect()->route('cek-pemasangan.index', ['nik' => $request->nik])->with('sukses', 'Pilihan metode pembayaran direset. Silakan klik Bayar Sekarang untuk memilih ulang.');
        }
        
        return back();
    }

    public function callbackRab(Request $request)
    {
        $serverKey = (string) config('services.midtrans.server_key_pasang');
        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmount = (string) $request->input('gross_amount', '');
        $signature = (string) $request->input('signature_key', '');

        abort_if($serverKey === '' || $orderId === '' || $statusCode === '' || $grossAmount === '' || $signature === '', 403);
        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
        abort_unless(hash_equals($expectedSignature, $signature), 403);

        abort_unless(preg_match('/^RAB-(\d+)-\d+$/', $orderId, $matches) === 1, 400);

        if (in_array($request->input('transaction_status'), ['capture', 'settlement'], true)) {
            // Pastikan order yang dibayar masih merupakan order aktif milik pelanggan.
            \App\Models\Pelanggan::whereKey((int) $matches[1])
                ->where('order_id_pasang', $orderId)
                ->update([
                    'status_pembayaran_pasang' => 'Lunas',
                    'updated_at' => now(),
                ]);
        } elseif (in_array($request->input('transaction_status'), ['expire', 'cancel', 'deny'], true)) {
            \App\Models\Pelanggan::whereKey((int) $matches[1])
                ->where('order_id_pasang', $orderId)
                ->update([
                    'order_id_pasang' => null,
                    'snap_token_pasang' => null,
                    'updated_at' => now(),
                ]);
        }
        return response()->json(['message' => 'Callback diterima.']);
    }
}