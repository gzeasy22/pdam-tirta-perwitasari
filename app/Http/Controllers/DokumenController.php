<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DokumenController extends Controller
{
    /**
     * Menampilkan dokumen internal setelah pengguna melewati middleware auth.
     * Path dibatasi ke folder dokumen yang memang digunakan aplikasi.
     */
    public function lihatFile(string $jenis, string $nama_file): BinaryFileResponse
    {
        $folderPerJenis = [
            'berkas_ktp' => 'berkas_ktp',
            'berkas_rumah' => 'berkas_ktp', // kompatibilitas dengan lokasi upload versi lama
            'berkas_rab' => 'berkas_rab',
            'berkas_meter' => 'berkas_meter',
            'berkas_kepemilikan' => 'berkas_kepemilikan',
        ];

        abort_unless(isset($folderPerJenis[$jenis]), 404);

        $this->authorizeDocument($jenis, $nama_file);

        $relativePath = rawurldecode($nama_file);
        $relativePath = str_replace('\\', '/', $relativePath);

        // Tolak traversal, path absolut, null byte, dan segmen path yang tidak valid.
        abort_if(
            $relativePath === '' ||
            str_contains($relativePath, "\0") ||
            str_starts_with($relativePath, '/') ||
            preg_match('/(^|\/)\.\.?($|\/)/', $relativePath) === 1,
            404
        );

        $allowedFolders = array_values($folderPerJenis);
        $candidates = [];

        // Format penyimpanan baru: path relatif lengkap di disk local.
        if (str_starts_with($relativePath, 'rahasia/')) {
            $parts = explode('/', $relativePath);
            abort_unless(count($parts) === 3 && in_array($parts[1], $allowedFolders, true), 404);
            $candidates[] = ['local', $relativePath];
        } else {
            // Format lama: hanya nama file, folder ditentukan oleh parameter jenis.
            abort_if(str_contains($relativePath, '/'), 404);
            $candidates[] = ['local', 'rahasia/' . $folderPerJenis[$jenis] . '/' . $relativePath];
            // Kompatibilitas file lama yang pernah disimpan pada disk public.
            $candidates[] = ['public', $relativePath];
        }

        foreach ($candidates as [$disk, $path]) {
            $filesystem = Storage::disk($disk);
            if ($filesystem->exists($path)) {
                return response()->file($filesystem->path($path), [
                    'X-Content-Type-Options' => 'nosniff',
                    'Cache-Control' => 'private, no-store, max-age=0',
                ]);
            }
        }

        abort(404, 'Dokumen tidak ditemukan.');
    }

    /** Pastikan role dan cabang pengguna sesuai dengan pemilik dokumen. */
    private function authorizeDocument(string $jenis, string $namaFile): void
    {
        $user = auth()->user();
        $allowedRoles = $jenis === 'berkas_meter'
            ? ['super_admin', 'kepala_cabang', 'petugas_meter', 'kasir']
            : ['super_admin', 'kepala_cabang', 'petugas_pemasangan'];

        abort_unless($user && in_array($user->role, $allowedRoles, true), 403);

        if ($user->role === 'super_admin') {
            return;
        }

        $path = rawurldecode($namaFile);
        $basename = basename(str_replace('\\', '/', $path));

        if ($jenis === 'berkas_meter') {
            $document = DB::table('tagihans')
                ->join('pelanggans', 'pelanggans.id', '=', 'tagihans.pelanggan_id')
                ->where(function ($query) use ($path, $basename): void {
                    $query->where('tagihans.foto_meter', $path)
                        ->orWhere('tagihans.foto_meter', $basename);
                })
                ->first(['pelanggans.cabang_id']);
        } elseif ($jenis === 'berkas_kepemilikan') {
            $document = DB::table('pengajuan_balik_namas')
                ->join('pelanggans', 'pelanggans.id', '=', 'pengajuan_balik_namas.pelanggan_id')
                ->where(function ($query) use ($path, $basename): void {
                    $query->where('pengajuan_balik_namas.foto_ktp_baru', $path)
                        ->orWhere('pengajuan_balik_namas.foto_ktp_baru', $basename)
                        ->orWhere('pengajuan_balik_namas.foto_bukti_kepemilikan', $path)
                        ->orWhere('pengajuan_balik_namas.foto_bukti_kepemilikan', $basename);
                })
                ->first(['pelanggans.cabang_id']);
        } else {
            $columns = match ($jenis) {
                'berkas_rab' => ['foto_rab'],
                default => ['foto_ktp', 'foto_kk', 'foto_rumah', 'foto_selfie_ktp'],
            };

            $document = DB::table('pelanggans')
                ->where(function ($query) use ($columns, $path, $basename): void {
                    foreach ($columns as $column) {
                        $query->orWhere($column, $path)->orWhere($column, $basename);
                    }
                })
                ->first(['cabang_id']);
        }

        abort_unless($document && $user->cabang_id && (int) $document->cabang_id === (int) $user->cabang_id, 403);
    }
}
