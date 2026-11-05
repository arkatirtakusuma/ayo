<?php

namespace App\Http\Controllers;

use App\Models\Usulan;
use App\Models\Wilayah;
use App\Models\KategoriItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PetaUsulanPublikController extends Controller
{
    public function index()
    {
        $tahunTersedia = Usulan::select('tahun_siklus')->distinct()->orderByDesc('tahun_siklus')->pluck('tahun_siklus');
        $kecamatans = Wilayah::where('level', 'KECAMATAN')->orderBy('nama')->get();
        $kelurahans = Wilayah::where('level', 'KELURAHAN')->get(['id', 'nama', 'id_induk']);
        $kategoris = KategoriItem::where('aktif', true)->orderBy('nama_kategori')->get();
        
        $tahunAktif = tahun_siklus_aktif(); // <--- TAMBAHKAN INI

        return view('publik.peta-usulan', compact('tahunTersedia', 'kecamatans', 'kelurahans', 'kategoris', 'tahunAktif'));
    }

    public function iframe()
    {
        return view('publik.peta-iframe');
    }

    public function api(Request $request)
    {
        $query = Usulan::query()
            // TAMBAHKAN 'usulan.id_kategori_item' DI SINI
            ->select('usulan.id', 'usulan.kode_ayo', 'usulan.nama_item_snapshot', 'usulan.status', 'usulan.tahun_siklus', 'usulan.id_wilayah', 'usulan.id_kategori_item')
            ->selectRaw('ST_X(usulan.lokasi_pekerjaan::geometry) as lng, ST_Y(usulan.lokasi_pekerjaan::geometry) as lat')
            ->whereNotNull('usulan.lokasi_pekerjaan')
            ->with(['kategoriItem:id,nama_kategori', 'wilayah:id,nama,id_induk', 'wilayah.induk:id,nama']);

        // Filter Kecamatan (melalui relasi wilayah.induk)
        if ($request->filled('kecamatan')) {
            $query->whereHas('wilayah', function($q) use ($request) {
                $q->where('id_induk', $request->kecamatan);
            });
        }

        // Filter Kelurahan
        if ($request->filled('kelurahan')) {
            $query->where('usulan.id_wilayah', $request->kelurahan);
        }

        if ($request->filled('tahun')) $query->where('usulan.tahun_siklus', $request->tahun);
        if ($request->filled('kecamatan')) {
            $query->whereHas('wilayah', fn($q) => $q->where('id_induk', $request->kecamatan));
        }
        if ($request->filled('kelurahan')) $query->where('usulan.id_wilayah', $request->kelurahan);
        if ($request->filled('kategori') && is_array($request->kategori)) {
            $query->whereIn('usulan.id_kategori_item', $request->kategori);
        }

        $usulan = $query->limit(1000)->get();
        return response()->json($usulan);
    }
}