<?php

namespace App\Http\Controllers;

use App\Models\Usulan;
use App\Models\Wilayah;
use App\Models\KategoriItem;
use App\Enums\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PetaUsulanController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // 1. Ambil semua kategori (jangan filter tahun, biarkan JS yang memfilter)
        $kategoris = KategoriItem::where('aktif', true)
            ->orderBy('nama_kategori')
            ->get(['id', 'nama_kategori', 'tahun_kamus']); // ✅ Tambah tahun_kamus

        $kelurahans = collect();
        $kampungs = collect(); // ✅ Tambah variabel kampungs
        
        if ($user->role === Role::OP_KECAMATAN) {
            $kelurahans = Wilayah::where('level', 'KELURAHAN')
                ->where('id_induk', $user->id_wilayah)
                ->orderBy('nama')
                ->get(['id', 'nama']);

            $kelurahanIds = $kelurahans->pluck('id');
            $kampungs = Wilayah::where('level', 'KAMPUNG')
                ->whereIn('id_induk', $kelurahanIds)
                ->orderBy('nama')->get(['id', 'nama', 'id_induk']);
                
        } elseif ($user->role === Role::OP_KELURAHAN) {
            $kampungs = Wilayah::where('level', 'KAMPUNG')
                ->where('id_induk', $user->id_wilayah)
                ->orderBy('nama')->get(['id', 'nama', 'id_induk']);
        }

        $tahunTersedia = Usulan::where('tenant_id', $user->tenant_id)
            ->distinct()
            ->orderByDesc('tahun_siklus')
            ->pluck('tahun_siklus');
        $tahunAktif = tahun_siklus_aktif();
        if (!$tahunTersedia->contains($tahunAktif)) {
            $tahunTersedia->push($tahunAktif);
        }
        $tahunTersedia = $tahunTersedia->sortDesc()->values();

        // === GeoJSON URLs (route serving, bukan asset langsung) ===
        $kodeTenant = strtolower(app()->bound('tenant') ? app('tenant')->kode_tenant : 'yog');
        $urlGeoKampung = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kampung.geojson']);
        $urlGeoKelurahan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kelurahan.geojson']);
        $urlGeoKecamatan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kecamatan.geojson']);

        // === Filter batas wilayah per role (kosongkan jika role tidak punya wilayah spesifik) ===
        // === Filter batas wilayah per role ===
        $filterKelurahan = null;
        $filterKecamatan = null;
        $allowedKelurahanNames = [];   // ← BARU
        if ($user->role === Role::OP_KELURAHAN) {
            $filterKelurahan = $user->wilayah?->nama;
            $filterKecamatan = $user->wilayah?->induk?->nama;
        } elseif ($user->role === Role::OP_KECAMATAN) {
            $filterKecamatan = $user->wilayah?->nama;
            // ← BARU: ambil nama-nama kelurahan di kecamatan ini
            $allowedKelurahanNames = Wilayah::where('level', 'KELURAHAN')
                ->where('id_induk', $user->id_wilayah)
                ->pluck('nama')
                ->toArray();
        }
        // SKPD, Bappeda, Admin: keduanya null → tampil semua batas wilayah

        // Detail URL template (hanya untuk list; saat ini tidak dipakai karena list dihapus)
        $detailUrlTemplate = null;
        if ($user->role === Role::OP_KELURAHAN) {
            $detailUrlTemplate = url('/operator/kelurahan/usulan/__ID__');
        } elseif ($user->role === Role::OP_KECAMATAN) {
            $detailUrlTemplate = url('/operator/kecamatan/usulan/__ID__');
        }

        return view('operator.peta-usulan', [
            'kategoris'         => $kategoris,
            'kelurahans'        => $kelurahans,
            'kampungs'          => $kampungs,
            'role'              => $user->role->value,
            'tahunAktif'        => $tahunAktif,
            'tahunTersedia'     => $tahunTersedia,
            'urlGeoKampung'     => $urlGeoKampung,
            'urlGeoKelurahan'   => $urlGeoKelurahan,
            'urlGeoKecamatan'   => $urlGeoKecamatan,
            'filterKelurahan'   => $filterKelurahan,
            'filterKecamatan'   => $filterKecamatan,
            'allowedKelurahanNames' => $allowedKelurahanNames,
            'detailUrlTemplate' => $detailUrlTemplate,
        ]);
    }

    public function api(Request $request)
    {
        $user = auth()->user();

        $query = Usulan::query()
            ->where('usulan.tenant_id', $user->tenant_id)
            ->select(
                'usulan.id', 'usulan.kode_ayo', 'usulan.nama_item_snapshot', 'usulan.nama_item_manual',
                'usulan.status', 'usulan.permasalahan', 'usulan.id_wilayah', 'usulan.id_kampung',
                'usulan.id_kategori_item', 'usulan.tahun_siklus', 'usulan.sla_deadline',
                'usulan.sasaran_miskin', 'usulan.sasaran_difabel', 'usulan.sasaran_anak', 
                'usulan.sasaran_perempuan', 'usulan.sasaran_lansia'
            )
            ->selectRaw('ST_X(COALESCE(usulan.lokasi_pekerjaan, usulan.lokasi_pelapor)::geometry) as lng')
            ->selectRaw('ST_Y(COALESCE(usulan.lokasi_pekerjaan, usulan.lokasi_pelapor)::geometry) as lat')
            ->where(function ($q) {
                $q->whereNotNull('usulan.lokasi_pekerjaan')
                  ->orWhereNotNull('usulan.lokasi_pelapor');
            })
            ->with(['wilayah:id,nama,id_induk', 'wilayah.induk:id,nama', 'kategoriItem:id,nama_kategori', 'kampung:id,nama']);

        // 🔒 KUNCI WILAYAH MUTLAK BERDASARKAN ROLE
        if ($user->role === Role::OP_KELURAHAN) {
            $query->where('usulan.id_wilayah', $user->id_wilayah);
            
            // Jika operator memilih kampung spesifik
            if ($request->filled('kampung')) {
                // Pastikan kampung itu milik kelurahan user, baru difilter
                $isValidKampung = Wilayah::where('id', $request->kampung)
                    ->where('level', 'KAMPUNG')
                    ->where('id_induk', $user->id_wilayah)
                    ->exists();
                if ($isValidKampung) {
                    $query->where('usulan.id_kampung', $request->kampung);
                }
            }

        } elseif ($user->role === Role::OP_KECAMATAN) {
            $kelurahanIds = Wilayah::where('level', 'KELURAHAN')->where('id_induk', $user->id_wilayah)->pluck('id')->toArray();
            $allowedIds = array_merge($kelurahanIds, [$user->id_wilayah]);
            $query->whereIn('usulan.id_wilayah', $allowedIds);

            if ($request->filled('kelurahan')) {
                if (in_array($request->kelurahan, $kelurahanIds)) {
                    $query->where('usulan.id_wilayah', $request->kelurahan);
                }
            }
            if ($request->filled('kampung')) {
                $query->where('usulan.id_kampung', $request->kampung);
            }

        } elseif ($user->role === Role::OP_SKPD) {
            $query->whereHas('penerusanSkpd', function ($q) use ($user) {
                $q->where('id_skpd', $user->id_skpd);
            });
        }

        // Filter Tahun & Status
        $tahun = $request->filled('tahun') ? (int) $request->tahun : tahun_siklus_aktif();
        $query->where('usulan.tahun_siklus', $tahun);

        if ($request->filled('status')) {
            $query->where('usulan.status', $request->status);
        } else {
            $query->whereNotIn('usulan.status', ['DITOLAK_KELURAHAN', 'DITOLAK_KECAMATAN', 'DITOLAK_SKPD', 'DIKEMBALIKAN_KE_WARGA']);
        }

        // Filter Kategori
        if ($request->filled('kategori') && is_array($request->kategori)) {
            $hasEmpty = in_array('__EMPTY__', $request->kategori);
            $realIds = array_filter($request->kategori, fn($v) => $v !== '__EMPTY__');
            $query->where(function($q) use ($hasEmpty, $realIds) {
                if (!empty($realIds)) $q->whereIn('usulan.id_kategori_item', $realIds);
                if ($hasEmpty) $q->orWhereNull('usulan.id_kategori_item');
            });
        }

        return response()->json($query->limit(2000)->get());
    }

    public function getWilayahProfile(Request $request)
    {
        $user = auth()->user();
        $tahunAktif = tahun_siklus_aktif();

        $namaWilayahRaw = $request->query('nama');
        $level = strtoupper($request->query('level'));

        if (!$namaWilayahRaw || !in_array($level, ['KECAMATAN', 'KELURAHAN', 'KAMPUNG'])) {
            return response()->json(['error' => 'Parameter tidak valid'], 400);
        }

        // Bersihkan nama
        $namaClean = preg_replace('/^(KEC\.|KECAMATAN|KEL\.|KELURAHAN|KAMPUNG|KEMANTREN|KAPANEWON)\s+/i', '', $namaWilayahRaw);
        $namaClean = trim($namaClean);

        $wilayah = Wilayah::where('tenant_id', $user->tenant_id)
            ->where('level', $level)
            ->where('nama', 'ilike', $namaClean)
            ->first();

        if (!$wilayah) {
            return response()->json(['error' => 'Wilayah tidak ditemukan.'], 404);
        }

        $queryBase = Usulan::where('tenant_id', $user->tenant_id)
            ->where('tahun_siklus', $tahunAktif);

        // 🔒 PENGAMANAN SCOPE: Pastikan user hanya bisa melihat wilayah yang diizinkan
        if ($user->role === Role::OP_KELURAHAN) {
            // Hanya boleh melihat kelurahan sendiri atau kampung di bawahnya
            if ($level === 'KECAMATAN') {
                return response()->json(['error' => 'Akses ditolak.'], 403);
            }
            if ($level === 'KELURAHAN' && $wilayah->id !== $user->id_wilayah) {
                return response()->json(['error' => 'Akses ditolak.'], 403);
            }
            if ($level === 'KAMPUNG' && $wilayah->id_induk !== $user->id_wilayah) {
                return response()->json(['error' => 'Akses ditolak.'], 403);
            }
        } elseif ($user->role === Role::OP_KECAMATAN) {
            // Hanya boleh melihat kecamatan sendiri atau kelurahan/kampung di bawahnya
            if ($level === 'KECAMATAN' && $wilayah->id !== $user->id_wilayah) {
                return response()->json(['error' => 'Akses ditolak.'], 403);
            }
            if ($level === 'KELURAHAN' && $wilayah->id_induk !== $user->id_wilayah) {
                return response()->json(['error' => 'Akses ditolak.'], 403);
            }
            if ($level === 'KAMPUNG') {
                $parentKelurahan = Wilayah::find($wilayah->id_induk);
                if ($parentKelurahan && $parentKelurahan->id_induk !== $user->id_wilayah) {
                    return response()->json(['error' => 'Akses ditolak.'], 403);
                }
            }
        }

        if ($level === 'KECAMATAN') {
            $kelurahanIds = Wilayah::where('id_induk', $wilayah->id)->pluck('id')->toArray();
            $queryBase->whereIn('id_wilayah', $kelurahanIds);
        } elseif ($level === 'KELURAHAN') {
            $queryBase->where('id_wilayah', $wilayah->id);
        } elseif ($level === 'KAMPUNG') {
            $queryBase->where('id_kampung', $wilayah->id);
        }

        $totalUsulan = (clone $queryBase)->count();
        $totalPagu = (clone $queryBase)->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)'));
        $totalEstimasi = (clone $queryBase)->sum(DB::raw("CASE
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

        $topKategori = (clone $queryBase)
            ->select('id_kategori_item', DB::raw('count(*) as total'))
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

        // ✅ Hitung Breakdown Anggaran
        $breakdown = [
            'kelurahan' => (clone $queryBase)->whereIn('status', [\App\Enums\StatusUsulan::KEWENANGAN_KELURAHAN->value])->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)')),
            'kecamatan' => (clone $queryBase)->whereIn('status', [\App\Enums\StatusUsulan::KEWENANGAN_KECAMATAN->value])->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)')),
            'skpd' => (clone $queryBase)->whereIn('status', [\App\Enums\StatusUsulan::DITERUSKAN_KE_SKPD->value, \App\Enums\StatusUsulan::DITINDAKLANJUTI->value, \App\Enums\StatusUsulan::DITANGGAPI_BELUM_TINDAK->value])->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)')),
            'rekap' => (clone $queryBase)->whereIn('status', [\App\Enums\StatusUsulan::MASUK_REKAP_KOTA->value, \App\Enums\StatusUsulan::SELESAI->value])->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)')),
            'belum' => (clone $queryBase)->whereIn('status', [\App\Enums\StatusUsulan::USULAN_BARU->value, \App\Enums\StatusUsulan::DIVERIFIKASI->value, \App\Enums\StatusUsulan::DITERUSKAN_KE_KECAMATAN->value])->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)')),
            'ditolak' => (clone $queryBase)->whereIn('status', [\App\Enums\StatusUsulan::DITOLAK_KELURAHAN->value, \App\Enums\StatusUsulan::DITOLAK_KECAMATAN->value, \App\Enums\StatusUsulan::DITOLAK_SKPD->value])->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)')),
        ];

        return response()->json([
            'nama_wilayah' => $wilayah->nama,
            'level' => $level,
            'total_usulan' => $totalUsulan,
            'total_estimasi' => $totalEstimasi,
            'total_pagu_wilayah' => $totalPagu, // ✅ Pastikan kunci ini ada dan berisi angka
            'breakdown' => $breakdown,
            'top_kategori' => $topKategori
        ]);
    }

    public function iframe()
    {
        return view('operator.peta-iframe');
    }
}