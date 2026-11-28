<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Profil;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function index(): View
    {
        $profils = Profil::query()
            ->orderBy('kategori')
            ->orderBy('nama_atau_judul')
            ->get();

        return view('admin.profil.index', compact('profils'));
    }

    public function create(): View
    {
        return view('admin.profil.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kategori' => ['required', 'in:dewan_pengawas,direksi,manajemen'],
            'nama_atau_judul' => ['required', 'string', 'max:255'],
            'jabatan_atau_keterangan' => ['nullable', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:10000'],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $validated['foto'] = $request->file('foto')->store('profil_fotos', 'public');

        try {
            Profil::create($validated);
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($validated['foto']);
            throw $exception;
        }

        return redirect()->route('admin.profil.index')->with('success', 'Data profil berhasil ditambahkan.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $profil = Profil::findOrFail($id);
        $foto = $profil->foto;
        $profil->delete();

        if ($foto) {
            Storage::disk('public')->delete($foto);
        }

        return redirect()->route('admin.profil.index')->with('success', 'Data profil berhasil dihapus.');
    }
}
