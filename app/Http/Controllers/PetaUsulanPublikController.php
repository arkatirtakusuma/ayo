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

        // ✅ URL GeoJSON berdasarkan folder public/storage/geojson/yog/
        // Gunakan asset() agar URL-nya absolut (http://domain.com/storage/...)
        $kodeTenant = strtolower(app()->bound('tenant') ? app('tenant')->kode_tenant : 'yog');
        
        // Sesuaikan nama file persis dengan yang ada di folder Anda
        $urlGeoKampung = asset("storage/geojson/{$kodeTenant}/batas_kampung.geojson");
        $urlGeoKelurahan = asset("storage/geojson/{$kodeTenant}/batas_kelurahan.geojson");
        $urlGeoKecamatan = asset("storage/geojson/{$kodeTenant}/batas_kecamatan.geojson");

        // ✅ TAMBAHKAN INI: Deteksi Role User untuk Filter Peta
        $user = auth()->user();
        $filterKelurahan = null;
        $filterKecamatan = null;

        if ($user) {
            if (in_array($user->role, [\App\Enums\Role::WARGA, \App\Enums\Role::OP_KELURAHAN])) {
                // Warga & Operator Kelurahan: Hanya lihat kelurahannya sendiri
                $filterKelurahan = $user->wilayah?->nama; 
                $filterKecamatan = $user->wilayah?->induk?->nama; 
            } elseif ($user->role === \App\Enums\Role::OP_KECAMATAN) {
                // Operator Kecamatan: Lihat seluruh kecamatannya
                $filterKecamatan = $user->wilayah?->nama;
            }
            // Bappeda & Admin: Biarkan null (tampil semua)
        }

        return view('publik.peta-usulan', compact(
            'tahunTersedia', 'kecamatans', 'kelurahans', 'kategoris', 
            'tahunAktif', 'urlGeoKelurahan', 'urlGeoKecamatan', 'urlGeoKampung',
        ));
    }

    public function iframe()
    {
        return view('publik.peta-iframe');
    }

    public function api(Request $request)
    {
        $query = Usulan::query()
            ->where('usulan.tenant_id', app()->bound('tenant') ? app('tenant')->id : 0)
            // Tambahkan kolom sasaran ke select
            ->select('usulan.id', 'usulan.kode_ayo', 'usulan.nama_item_snapshot', 'usulan.nama_item_manual', 'usulan.status', 'usulan.tahun_siklus', 'usulan.id_wilayah', 'usulan.id_kategori_item', 
                     'usulan.sasaran_miskin', 'usulan.sasaran_difabel', 'usulan.sasaran_anak', 'usulan.sasaran_perempuan', 'usulan.sasaran_lansia')
            ->selectRaw('ST_X(COALESCE(usulan.lokasi_pekerjaan, usulan.lokasi_pelapor)::geometry) as lng, ST_Y(COALESCE(usulan.lokasi_pekerjaan, usulan.lokasi_pelapor)::geometry) as lat')
            ->where(function($q) {
                $q->whereNotNull('usulan.lokasi_pekerjaan')
                  ->orWhereNotNull('usulan.lokasi_pelapor');
            })
            ->with(['kategoriItem:id,nama_kategori', 'wilayah:id,nama,id_induk', 'wilayah.induk:id,nama']);

        // Filter Kecamatan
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
        
        if ($request->filled('kategori') && is_array($request->kategori)) {
            $query->whereIn('usulan.id_kategori_item', $request->kategori);
        }

        // ✅ FILTER SASARAN KHUSUS (BARU)
        if ($request->filled('sasaran')) {
            $validSasaran = ['miskin', 'difabel', 'anak', 'perempuan', 'lansia'];
            if (in_array($request->sasaran, $validSasaran)) {
                $query->where('usulan.sasaran_' . $request->sasaran, true);
            }
        }

        $usulan = $query->limit(2000)->get();
        
        return response()->json($usulan);
    }
}