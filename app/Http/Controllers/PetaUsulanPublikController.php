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
        $kampungs = Wilayah::where('level', 'KAMPUNG')->get(['id', 'nama', 'id_induk']); // ✅ BARU
        $kategoris = KategoriItem::where('aktif', true)
        ->orderBy('nama_kategori')
        ->get(['id', 'nama_kategori', 'tahun_kamus']); // ✅ Tambahkan tahun_kamus
        
        $tahunAktif = tahun_siklus_aktif();

        $kodeTenant = strtolower(app()->bound('tenant') ? app('tenant')->kode_tenant : 'yog');
        
        $urlGeoKampung = asset("storage/geojson/{$kodeTenant}/batas_kampung.geojson");
        $urlGeoKelurahan = asset("storage/geojson/{$kodeTenant}/batas_kelurahan.geojson");
        $urlGeoKecamatan = asset("storage/geojson/{$kodeTenant}/batas_kecamatan.geojson");

        $user = auth()->user();
        $filterKelurahan = null;
        $filterKecamatan = null;

        if ($user) {
            if (in_array($user->role, [\App\Enums\Role::WARGA, \App\Enums\Role::OP_KELURAHAN])) {
                $filterKelurahan = $user->wilayah?->nama; 
                $filterKecamatan = $user->wilayah?->induk?->nama; 
            } elseif ($user->role === \App\Enums\Role::OP_KECAMATAN) {
                $filterKecamatan = $user->wilayah?->nama;
            }
        }

        return view('publik.peta-usulan', compact(
            'tahunTersedia', 'kecamatans', 'kelurahans', 'kampungs', 'kategoris', // ✅ tambah $kampungs
            'tahunAktif', 'urlGeoKelurahan', 'urlGeoKecamatan', 'urlGeoKampung',
            'filterKelurahan', 'filterKecamatan'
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
            ->select('usulan.id', 'usulan.kode_ayo', 'usulan.nama_item_snapshot', 'usulan.nama_item_manual', 'usulan.status', 'usulan.tahun_siklus', 'usulan.id_wilayah', 'usulan.id_kampung', 'usulan.id_kategori_item', 
                     'usulan.sasaran_miskin', 'usulan.sasaran_difabel', 'usulan.sasaran_anak', 'usulan.sasaran_perempuan', 'usulan.sasaran_lansia')
            ->selectRaw('ST_X(COALESCE(usulan.lokasi_pekerjaan, usulan.lokasi_pelapor)::geometry) as lng, ST_Y(COALESCE(usulan.lokasi_pekerjaan, usulan.lokasi_pelapor)::geometry) as lat')
            ->where(function($q) {
                $q->whereNotNull('usulan.lokasi_pekerjaan')
                  ->orWhereNotNull('usulan.lokasi_pelapor');
            })
            ->with(['kategoriItem:id,nama_kategori', 'wilayah:id,nama,id_induk', 'wilayah.induk:id,nama', 'kampung:id,nama']);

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

        // ✅ Filter Kampung (BARU)
        if ($request->filled('kampung')) {
            $query->where('usulan.id_kampung', $request->kampung);
        }

        if ($request->filled('tahun')) $query->where('usulan.tahun_siklus', $request->tahun);
        
        if ($request->filled('kategori') && is_array($request->kategori)) {
            $query->whereIn('usulan.id_kategori_item', $request->kategori);
        }

        if ($request->filled('sasaran')) {
            $validSasaran = ['miskin', 'difabel', 'anak', 'perempuan', 'lansia'];
            if (in_array($request->sasaran, $validSasaran)) {
                $query->where('usulan.sasaran_' . $request->sasaran, true);
            }
        }

        $usulan = $query->limit(2000)->get();
        
        return response()->json($usulan);
    }

    public function getWilayahProfile(Request $request)
    {
        // ✅ Perbaikan: Ambil tenant_id dengan benar
        $tenantId = app()->bound('tenant') ? app('tenant')->id : 0;
        $tahunAktif = tahun_siklus_aktif();

        $namaWilayahRaw = $request->query('nama');
        $level = strtoupper($request->query('level'));

        if (!$namaWilayahRaw || !in_array($level, ['KECAMATAN', 'KELURAHAN', 'KAMPUNG'])) {
            return response()->json(['error' => 'Parameter tidak valid'], 400);
        }

        $namaClean = preg_replace('/^(KEC\.|KECAMATAN|KEL\.|KELURAHAN|KAMPUNG|KEMANTREN|KAPANEWON)\s+/i', '', $namaWilayahRaw);
        $namaClean = trim($namaClean);

        $wilayah = \App\Models\Wilayah::where('tenant_id', $tenantId)
            ->where('level', $level)
            ->where('nama', 'ilike', $namaClean)
            ->first();

        if (!$wilayah) {
            return response()->json(['error' => 'Wilayah tidak ditemukan.'], 404);
        }

        $queryBase = \App\Models\Usulan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif);

        if ($level === 'KECAMATAN') {
            $kelurahanIds = \App\Models\Wilayah::where('id_induk', $wilayah->id)->pluck('id')->toArray();
            $queryBase->whereIn('id_wilayah', $kelurahanIds);
        } elseif ($level === 'KELURAHAN') {
            $queryBase->where('id_wilayah', $wilayah->id);
        } elseif ($level === 'KAMPUNG') {
            $queryBase->where('id_kampung', $wilayah->id);
        }

        $totalUsulan = (clone $queryBase)->count();
        $totalPagu = (clone $queryBase)->sum(\DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)'));
        $totalEstimasi = (clone $queryBase)->sum(\DB::raw("CASE
            WHEN sumber_usulan = 'WARGA'
                AND COALESCE(estimasi_harga_warga, 0) > 0
                THEN estimasi_harga_warga

            WHEN sumber_usulan IN ('KELURAHAN', 'KECAMATAN')
                AND COALESCE(estimasi_harga_operator, 0) > 0
                THEN estimasi_harga_operator

            ELSE (
                COALESCE(volume_nilai, 0) *
                (
                    COALESCE(harga_satuan_min_snapshot, 0) +
                    COALESCE(harga_satuan_max_snapshot, 0)
                ) / 2
            )
        END"));

        $breakdown = [
            'kelurahan' => (clone $queryBase)->whereIn('status', [\App\Enums\StatusUsulan::KEWENANGAN_KELURAHAN->value])->sum(\DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)')),
            'kecamatan' => (clone $queryBase)->whereIn('status', [\App\Enums\StatusUsulan::KEWENANGAN_KECAMATAN->value])->sum(\DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)')),
            'skpd' => (clone $queryBase)->whereIn('status', [\App\Enums\StatusUsulan::DITERUSKAN_KE_SKPD->value, \App\Enums\StatusUsulan::DITINDAKLANJUTI->value, \App\Enums\StatusUsulan::DITANGGAPI_BELUM_TINDAK->value])->sum(\DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)')),
            'rekap' => (clone $queryBase)->whereIn('status', [\App\Enums\StatusUsulan::MASUK_REKAP_KOTA->value, \App\Enums\StatusUsulan::SELESAI->value])->sum(\DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)')),
            'belum' => (clone $queryBase)->whereIn('status', [\App\Enums\StatusUsulan::USULAN_BARU->value, \App\Enums\StatusUsulan::DIVERIFIKASI->value, \App\Enums\StatusUsulan::DITERUSKAN_KE_KECAMATAN->value])->sum(\DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)')),
            'ditolak' => (clone $queryBase)->whereIn('status', [\App\Enums\StatusUsulan::DITOLAK_KELURAHAN->value, \App\Enums\StatusUsulan::DITOLAK_KECAMATAN->value, \App\Enums\StatusUsulan::DITOLAK_SKPD->value])->sum(\DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)')),
        ];

        $topKategori = (clone $queryBase)
            ->select('id_kategori_item', \DB::raw('count(*) as total'))
            ->whereNotNull('id_kategori_item')
            ->groupBy('id_kategori_item')
            ->orderByDesc('total')
            ->take(3)
            ->with('kategoriItem:id,nama_kategori')
            ->get()
            ->map(fn($item) => [
                'nama' => $item->kategoriItem ? $item->kategoriItem->nama_kategori : 'Lainnya',
                'total' => $item->total
            ]);

        return response()->json([
            'nama_wilayah' => $wilayah->nama,
            'level' => $level,
            'total_usulan' => $totalUsulan,
            'total_estimasi' => $totalEstimasi,
            'total_pagu_wilayah' => $totalPagu,
            'breakdown' => $breakdown,
            'top_kategori' => $topKategori
        ]);
    }
}