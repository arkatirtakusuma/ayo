<?php

namespace App\Http\Controllers;

use App\Models\VisiMisi;
use Illuminate\Http\Request;

class VisiMisiController extends Controller
{
    public function index()
    {
        $tahunAktif = tahun_siklus_aktif();
        // Urutkan dari periode terbaru
        $visiMisis = VisiMisi::orderByDesc('tahun_mulai')->get();
        return view('operator.bappeda.visi-misi.index', compact('visiMisis', 'tahunAktif'));
    }

    public function show(VisiMisi $visiMisi)
    {
        return view('operator.bappeda.visi-misi.show', compact('visiMisi'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tahun_mulai' => 'required|integer|min:2000|max:2100',
            'tahun_akhir' => 'required|integer|gte:tahun_mulai|max:2100',
            'visi' => 'required|string',
            'misi' => 'nullable|string',
            'tujuan' => 'nullable|string',
            'sasaran' => 'nullable|string',
        ]);

        VisiMisi::create($validated);

        return back()->with('sukses', 'Visi/Misi berhasil ditambahkan.');
    }

    public function update(Request $request, VisiMisi $visiMisi)
    {
        $validated = $request->validate([
            'tahun_mulai' => 'required|integer|min:2000|max:2100',
            'tahun_akhir' => 'required|integer|gte:tahun_mulai|max:2100',
            'visi' => 'required|string',
            'misi' => 'nullable|string',
            'tujuan' => 'nullable|string',
            'strategi' => 'nullable|string',
        ]);

        $visiMisi->update($validated);

        return back()->with('sukses', 'Visi/Misi berhasil diperbarui.');
    }

    public function destroy(VisiMisi $visiMisi)
    {
        // Cek apakah visi_misi ini sudah dipakai di kategori
        if ($visiMisi->kategoriItems()->exists()) {
            return back()->with('error', 'Gagal menghapus. Visi/Misi ini sudah terhubung dengan Kategori Item.');
        }

        $visiMisi->delete();
        return back()->with('sukses', 'Visi/Misi berhasil dihapus.');
    }
}