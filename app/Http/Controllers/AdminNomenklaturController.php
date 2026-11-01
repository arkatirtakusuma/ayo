<?php

namespace App\Http\Controllers;

use App\Models\BidangUrusan;
use App\Models\Program;
use App\Models\Kegiatan;
use App\Models\SubKegiatan;
use App\Models\KategoriItem;
use Illuminate\Http\Request;

class AdminNomenklaturController extends Controller
{
    public function index()
    {
        $tenantId = auth()->user()->tenant_id;
        
        // Ambil data berjenjang dari atas ke bawah
        $bidangs = BidangUrusan::where('tenant_id', $tenantId)
            ->with(['program.kegiatan.subKegiatan.kategori'])
            ->orderBy('nama')
            ->get();

        return view('operator.admin.nomenklatur', compact('bidangs'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'level' => 'required|in:BIDANG,PROGRAM,KEGIATAN,SUBKEGIATAN,KATEGORI',
            'nama' => 'required|string|max:255',
            'id_induk' => 'nullable|integer',
        ]);

        $tenantId = auth()->user()->tenant_id;
        $nama = $request->nama;
        $induk = $request->id_induk;

        try {
            switch ($request->level) {
                case 'BIDANG':
                    BidangUrusan::create(['tenant_id' => $tenantId, 'nama' => $nama, 'kode' => 'BU-' . rand(10,99)]);
                    break;
                case 'PROGRAM':
                    Program::create(['tenant_id' => $tenantId, 'id_bidang_urusan' => $induk, 'nama' => $nama, 'kode' => 'PRG-' . rand(10,99)]);
                    break;
                case 'KEGIATAN':
                    Kegiatan::create(['tenant_id' => $tenantId, 'id_program' => $induk, 'nama' => $nama, 'kode' => 'KEG-' . rand(10,99)]);
                    break;
                case 'SUBKEGIATAN':
                    SubKegiatan::create(['tenant_id' => $tenantId, 'id_kegiatan' => $induk, 'nama' => $nama, 'kode' => 'SUB-' . rand(10,99)]);
                    break;
                case 'KATEGORI':
                    KategoriItem::create(['tenant_id' => $tenantId, 'id_sub_kegiatan' => $induk, 'nama_kategori' => $nama, 'kode_kategori' => 'KAT-' . rand(10,99), 'tahun_kamus' => tahun_siklus_aktif()]);
                    break;
            }
            return back()->with('sukses', 'Nomenklatur berhasil ditambahkan.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menambahkan: ' . $e->getMessage());
        }
    }
}