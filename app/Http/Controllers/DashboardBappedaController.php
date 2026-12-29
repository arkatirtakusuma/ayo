<?php

namespace App\Http\Controllers;

use App\Enums\StatusKonsep;
use App\Enums\StatusUsulan;
use App\Models\KonsepKelurahan;
use App\Models\User;
use App\Models\Usulan;
use App\Models\Wilayah;
use App\Models\Skpd;
use App\Models\ItemKamusUsulan;
use App\Models\RiwayatStatus;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class DashboardBappedaController extends Controller
{
    private function resolveTenantId(): int
    {
        if (app()->bound('tenant') && app('tenant')) {
            return (int) app('tenant')->id;
        }

        $tenantId = auth()->user()->tenant_id;
        if ($tenantId) {
            return (int) $tenantId;
        }

        abort(403, 'Tenant tidak terdeteksi. Akses melalui subdomain pemda.');
    }

    private function rumusEstimasiUsulanSql(): string
    {
        return "
            CASE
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
            END
        ";
    }

    private function nilaiEstimasiUsulan(Usulan $usulan): float
    {
        $sumberUsulan = $usulan->sumber_usulan instanceof \App\Enums\SumberUsulan
            ? $usulan->sumber_usulan->value
            : $usulan->sumber_usulan;

        if (
            $sumberUsulan === 'WARGA' &&
            ($usulan->estimasi_harga_warga ?? 0) > 0
        ) {
            return (float) $usulan->estimasi_harga_warga;
        }

        if (
            in_array($sumberUsulan, ['KELURAHAN', 'KECAMATAN']) &&
            ($usulan->estimasi_harga_operator ?? 0) > 0
        ) {
            return (float) $usulan->estimasi_harga_operator;
        }

        return (float) (
            ($usulan->volume_nilai ?? 0) *
            (
                (($usulan->harga_satuan_min_snapshot ?? 0) +
                ($usulan->harga_satuan_max_snapshot ?? 0)) / 2
            )
        );
    }

    private function getGlobalStats($tenantId, $tahunAktif)
    {
        $base = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif);
        return [
            'totalUsulan' => (clone $base)->count(),
            'totalEstimasi' => (clone $base)->sum(DB::raw($this->rumusEstimasiUsulanSql())),
            'totalPagu' => (clone $base)->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)')),
        ];
    }

    public function ringkasanAnggaran(Request $request)
    {
        $tenantId = $this->resolveTenantId();
        $tahunAktif = tahun_siklus_aktif();

        $globalStats = $this->getGlobalStats($tenantId, $tahunAktif);

        // ✅ FUNGSI HELPER LOKAL UNTUK MENGHITUNG KATEGORI (NO OVERLAP)
        $hitungKategori = function ($query) {
            return [
                'jumlah' => (clone $query)->count(),
                'estimasi' => (clone $query)->sum(DB::raw($this->rumusEstimasiUsulanSql())),
                'disetujui' => (clone $query)->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)')),
            ];
        };

        $baseQuery = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif);

        // 1. KATEGORI IV: Luar Kamus
        $queryIV = (clone $baseQuery)->whereNull('id_item_kamus');
        $kategoriIV = $hitungKategori($queryIV);

        // 2. KATEGORI III: Luar Pagu
        $queryIII = (clone $baseQuery)->where('is_luar_pagu', true)->whereNotNull('id_item_kamus');
        $kategoriIII = $hitungKategori($queryIII);

        // 3. KATEGORI V: Rekap Kota
        $queryV = (clone $baseQuery)->whereIn('status', [StatusUsulan::MASUK_REKAP_KOTA->value, StatusUsulan::SELESAI->value])
            ->where('is_luar_pagu', false)->whereNotNull('id_item_kamus');
        $kategoriV = $hitungKategori($queryV);

        // 4. KATEGORI II.b: Kewenangan SKPD
        $statusSKPD = [StatusUsulan::DITERUSKAN_KE_SKPD->value, StatusUsulan::DITINDAKLANJUTI->value, StatusUsulan::DITANGGAPI_BELUM_TINDAK->value];
        $queryIIb = (clone $baseQuery)->whereIn('status', $statusSKPD)
            ->where('is_luar_pagu', false)->whereNotNull('id_item_kamus')
            ->whereNotIn('status', [StatusUsulan::MASUK_REKAP_KOTA->value, StatusUsulan::SELESAI->value]);
        $kategoriIIb = $hitungKategori($queryIIb);

        // 5. KATEGORI II.a: Kewenangan Kecamatan
        $statusKec = [StatusUsulan::KEWENANGAN_KECAMATAN->value, StatusUsulan::DITERUSKAN_KE_KECAMATAN->value];
        $queryIIa = (clone $baseQuery)->whereIn('status', $statusKec)
            ->where('is_luar_pagu', false)->whereNotNull('id_item_kamus')
            ->whereNotIn('status', array_merge($statusSKPD, [StatusUsulan::MASUK_REKAP_KOTA->value, StatusUsulan::SELESAI->value]));
        $kategoriIIa = $hitungKategori($queryIIa);

        // 6. KATEGORI I: Pagu Kelurahan
        $statusKel = [StatusUsulan::KEWENANGAN_KELURAHAN->value, StatusUsulan::DIVERIFIKASI->value];
        $queryI = (clone $baseQuery)->whereIn('status', $statusKel)
            ->where('is_luar_pagu', false)->whereNotNull('id_item_kamus')
            ->whereNotIn('status', array_merge($statusKec, $statusSKPD, [StatusUsulan::MASUK_REKAP_KOTA->value, StatusUsulan::SELESAI->value]));
        $kategoriI = $hitungKategori($queryI);

        // 7. KATEGORI 0: Belum Diputuskan
        $statusBelum = [StatusUsulan::USULAN_BARU->value, StatusUsulan::DIKEMBALIKAN_KE_WARGA->value];
        $query0 = (clone $baseQuery)->whereIn('status', $statusBelum)
            ->where('is_luar_pagu', false)->whereNotNull('id_item_kamus');
        $kategori0 = $hitungKategori($query0);

        $kategoriAnggaran = [
            'I'   => $kategoriI,
            'IIa' => $kategoriIIa,
            'IIb' => $kategoriIIb,
            'III' => $kategoriIII,
            'IV'  => $kategoriIV,
            'V'   => $kategoriV,
            '0'   => $kategori0,
        ];

        return view('operator.bappeda.dashboard-ringkasan-anggaran', compact(
            'globalStats', 'kategoriAnggaran', 'tahunAktif'
        ));
    }

    public function pergerakanWilayah(Request $request)
    {
        $tenantId = $this->resolveTenantId();
        $tahunAktif = tahun_siklus_aktif();

        $globalStats = $this->getGlobalStats($tenantId, $tahunAktif);

        $kecamatans = Wilayah::where('tenant_id', $tenantId)->where('level', 'KECAMATAN')->orderBy('nama')->get();
        
        $perKecamatan = $kecamatans->map(function($kec) use ($tenantId, $tahunAktif) {
            $idKelurahans = Wilayah::where('tenant_id', $tenantId)->where('level', 'KELURAHAN')->where('id_induk', $kec->id)->pluck('id')->toArray();
            $q = Usulan::where('tenant_id', $tenantId)->whereIn('id_wilayah', $idKelurahans)->where('tahun_siklus', $tahunAktif);
            
            $kec->total_usulan = (clone $q)->count();
            $kec->total_anggaran_usulan = (clone $q)->sum(DB::raw($this->rumusEstimasiUsulanSql()));
            $kec->total_anggaran_disetujui = (clone $q)->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)'));
            
            return $kec;
        });

        $perKecamatan = $this->paginateCollection($perKecamatan, $request, 15);

        return view('operator.bappeda.dashboard-pergerakan-wilayah', compact(
            'globalStats', 'perKecamatan', 'tahunAktif'
        ));
    }

    private function getJudulKategoriAnggaran($kodeKategori)
    {
        return match($kodeKategori) {
            'IV' => 'IV. Usulan di Luar Kamus',
            'III' => 'III. Usulan di Luar Pagu Musrenbang',
            'V' => 'V. Usulan Masuk Rekap Kota',
            'IIb' => 'II.b. Usulan Kewenangan SKPD',
            'IIa' => 'II.a. Usulan Kewenangan ' . label_wilayah(),
            'I' => 'I. Usulan Pagu ' . label_kelurahan(),
            '0' => '0. Usulan Belum Diputuskan',
            default => 'Kategori Anggaran Tidak Dikenal'
        };
    }

    private function applyKategoriAnggaranFilter($query, $kodeKategori)
    {
        $statusSKPD = [StatusUsulan::DITERUSKAN_KE_SKPD->value, StatusUsulan::DITINDAKLANJUTI->value, StatusUsulan::DITANGGAPI_BELUM_TINDAK->value];
        $statusKec = [StatusUsulan::KEWENANGAN_KECAMATAN->value, StatusUsulan::DITERUSKAN_KE_KECAMATAN->value];
        $statusKel = [StatusUsulan::KEWENANGAN_KELURAHAN->value, StatusUsulan::DIVERIFIKASI->value];

        if ($kodeKategori === 'IV') {
            $query->whereNull('id_item_kamus');
        } elseif ($kodeKategori === 'III') {
            $query->where('is_luar_pagu', true)->whereNotNull('id_item_kamus');
        } elseif ($kodeKategori === 'V') {
            $query->whereIn('status', [StatusUsulan::MASUK_REKAP_KOTA->value, StatusUsulan::SELESAI->value])->where('is_luar_pagu', false)->whereNotNull('id_item_kamus');
        } elseif ($kodeKategori === 'IIb') {
            $query->whereIn('status', $statusSKPD)->where('is_luar_pagu', false)->whereNotNull('id_item_kamus')->whereNotIn('status', [StatusUsulan::MASUK_REKAP_KOTA->value, StatusUsulan::SELESAI->value]);
        } elseif ($kodeKategori === 'IIa') {
            $query->whereIn('status', $statusKec)->where('is_luar_pagu', false)->whereNotNull('id_item_kamus')->whereNotIn('status', array_merge($statusSKPD, [StatusUsulan::MASUK_REKAP_KOTA->value, StatusUsulan::SELESAI->value]));
        } elseif ($kodeKategori === 'I') {
            $query->whereIn('status', $statusKel)->where('is_luar_pagu', false)->whereNotNull('id_item_kamus')->whereNotIn('status', array_merge($statusKec, $statusSKPD, [StatusUsulan::MASUK_REKAP_KOTA->value, StatusUsulan::SELESAI->value]));
        } elseif ($kodeKategori === '0') {
            $query->whereIn('status', [StatusUsulan::USULAN_BARU->value, StatusUsulan::DIKEMBALIKAN_KE_WARGA->value])->where('is_luar_pagu', false)->whereNotNull('id_item_kamus');
        }
        return $query;
    }

    public function detailKategoriAnggaranGlobal(Request $request, $kodeKategori)
    {
        $tenantId = $this->resolveTenantId();
        $tahunAktif = tahun_siklus_aktif();
        $judul = $this->getJudulKategoriAnggaran($kodeKategori);

        $kecamatans = Wilayah::where('tenant_id', $tenantId)->where('level', 'KECAMATAN')->orderBy('nama')->get();
        
        $perKecamatan = $kecamatans->map(function($kec) use ($tenantId, $tahunAktif, $kodeKategori) {
            $idKelurahans = Wilayah::where('tenant_id', $tenantId)->where('level', 'KELURAHAN')->where('id_induk', $kec->id)->pluck('id')->toArray();
            
            $q = Usulan::where('tenant_id', $tenantId)->whereIn('id_wilayah', $idKelurahans)->where('tahun_siklus', $tahunAktif);
            $this->applyKategoriAnggaranFilter($q, $kodeKategori);

            $kec->total_usulan = (clone $q)->count();
            $kec->total_estimasi = (clone $q)->sum(DB::raw($this->rumusEstimasiUsulanSql()));
            $kec->total_disetujui = (clone $q)->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)'));
            return $kec;
        })->values();

        $totalUsulan = $perKecamatan->sum('total_usulan');
        $totalEstimasi = $perKecamatan->sum('total_estimasi');
        $totalDisetujui = $perKecamatan->sum('total_disetujui');

        $perKecamatan = $this->paginateCollection($perKecamatan, $request, 15);

        return view('operator.bappeda.dashboard-kategori-anggaran-kecamatan', compact(
            'perKecamatan', 'judul', 'kodeKategori', 'tahunAktif', 'totalUsulan', 'totalEstimasi', 'totalDisetujui'
        ));
    }

    public function detailKategoriAnggaranKecamatan(Request $request, $kodeKategori, $id)
    {
        $tenantId = $this->resolveTenantId();
        $tahunAktif = tahun_siklus_aktif();
        $judul = $this->getJudulKategoriAnggaran($kodeKategori);

        $kecamatan = Wilayah::where('tenant_id', $tenantId)->findOrFail($id);
        
        $kelurahans = Wilayah::where('tenant_id', $tenantId)->where('level', 'KELURAHAN')->where('id_induk', $kecamatan->id)->orderBy('nama')->get();
        
        $perKelurahan = $kelurahans->map(function($kel) use ($tenantId, $tahunAktif, $kodeKategori) {
            $q = Usulan::where('tenant_id', $tenantId)->where('id_wilayah', $kel->id)->where('tahun_siklus', $tahunAktif);
            $this->applyKategoriAnggaranFilter($q, $kodeKategori);

            $kel->total_usulan = (clone $q)->count();
            $kel->total_estimasi = (clone $q)->sum(DB::raw($this->rumusEstimasiUsulanSql()));
            $kel->total_disetujui = (clone $q)->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)'));
            return $kel;
        })->values();

        $totalUsulan = $perKelurahan->sum('total_usulan');
        $totalEstimasi = $perKelurahan->sum('total_estimasi');
        $totalDisetujui = $perKelurahan->sum('total_disetujui');

        $perKelurahan = $this->paginateCollection($perKelurahan, $request, 15);

        return view('operator.bappeda.dashboard-kategori-anggaran-kelurahan', compact(
            'kecamatan', 'perKelurahan', 'judul', 'kodeKategori', 'tahunAktif', 'totalUsulan', 'totalEstimasi', 'totalDisetujui'
        ));
    }

    public function detailKategoriAnggaranKelurahan(Request $request, $kodeKategori, $id)
    {
        $tenantId = $this->resolveTenantId();
        $tahunAktif = tahun_siklus_aktif();
        $judul = $this->getJudulKategoriAnggaran($kodeKategori);

        $kelurahan = Wilayah::where('tenant_id', $tenantId)->findOrFail($id);
        $kecamatan = Wilayah::find($kelurahan->id_induk);

        $kampungs = Wilayah::where('tenant_id', $tenantId)->where('level', 'KAMPUNG')->where('id_induk', $kelurahan->id)->orderBy('nama')->get();
        
        $perKampung = $kampungs->map(function($kam) use ($tenantId, $tahunAktif, $kodeKategori) {
            $q = Usulan::where('tenant_id', $tenantId)->where('id_kampung', $kam->id)->where('tahun_siklus', $tahunAktif);
            $this->applyKategoriAnggaranFilter($q, $kodeKategori);

            $kam->total_usulan = (clone $q)->count();
            $kam->total_estimasi = (clone $q)->sum(DB::raw($this->rumusEstimasiUsulanSql()));
            $kam->total_disetujui = (clone $q)->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)'));
            return $kam;
        })->values();

        $totalUsulan = $perKampung->sum('total_usulan');
        $totalEstimasi = $perKampung->sum('total_estimasi');
        $totalDisetujui = $perKampung->sum('total_disetujui');

        $perKampung = $this->paginateCollection($perKampung, $request, 15);

        return view('operator.bappeda.dashboard-kategori-anggaran-kampung', compact(
            'kelurahan', 'kecamatan', 'perKampung', 'judul', 'kodeKategori', 'tahunAktif', 'totalUsulan', 'totalEstimasi', 'totalDisetujui'
        ));
    }

    public function detailKategoriAnggaranKampung(Request $request, $kodeKategori, $id)
    {
        $tenantId = $this->resolveTenantId();
        $tahunAktif = tahun_siklus_aktif();
        $judul = $this->getJudulKategoriAnggaran($kodeKategori);

        $kampung = Wilayah::where('tenant_id', $tenantId)->findOrFail($id);
        $kelurahan = Wilayah::find($kampung->id_induk);
        $kecamatan = Wilayah::find($kelurahan->id_induk);

        $query = Usulan::with(['warga', 'itemKamus.kategori', 'wilayah.induk'])
            ->where('tenant_id', $tenantId)
            ->where('id_kampung', $kampung->id)
            ->where('tahun_siklus', $tahunAktif);

        $this->applyKategoriAnggaranFilter($query, $kodeKategori);

        $usulans = $query->orderByDesc('created_at')->paginate(20)->withQueryString();

        $totalUsulan = $usulans->total();
        $totalEstimasi = $usulans->sum(
            fn ($u) => $this->nilaiEstimasiUsulan($u)
        );
        $totalDisetujui = $usulans->sum(function($u) {
            return ($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0);
        });

        return view('operator.bappeda.dashboard-kategori-anggaran-usulan', compact(
            'usulans', 'judul', 'kodeKategori', 'tahunAktif', 'totalUsulan', 'totalEstimasi', 'totalDisetujui',
            'kecamatan', 'kelurahan', 'kampung'
        ));
    }

    private function applyKategoriKamusFilter($query, $kategoriId)
    {
        if ($kategoriId === 'null' || empty($kategoriId)) {
            $query->whereNull('id_kategori_item');
        } else {
            $query->where('id_kategori_item', $kategoriId);
        }
        return $query;
    }

    public function detailKategoriKamusKecamatan(Request $request, $kecamatanId, $kategoriId)
    {
        $tenantId = $this->resolveTenantId();
        $tahunAktif = tahun_siklus_aktif();

        $kecamatan = Wilayah::where('tenant_id', $tenantId)->findOrFail($kecamatanId);
        $kategori = $kategoriId === 'null' ? null : \App\Models\KategoriItem::findOrFail($kategoriId);
        $namaKategori = $kategori ? $kategori->nama_kategori : 'Tanpa Kategori / Luar Kamus';

        $kelurahans = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KELURAHAN')
            ->where('id_induk', $kecamatan->id)
            ->orderBy('nama')
            ->get();

        $perKelurahan = $kelurahans->map(function($kel) use ($tenantId, $tahunAktif, $kategoriId) {
            $q = Usulan::where('tenant_id', $tenantId)->where('id_wilayah', $kel->id)->where('tahun_siklus', $tahunAktif);
            $this->applyKategoriKamusFilter($q, $kategoriId);

            $kel->total_usulan = (clone $q)->count();
            $kel->total_estimasi = (clone $q)->sum(DB::raw($this->rumusEstimasiUsulanSql()));
            $kel->total_disetujui = (clone $q)->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)'));
            return $kel;
        })->values();

        $totalUsulan = $perKelurahan->sum('total_usulan');
        $totalEstimasi = $perKelurahan->sum('total_estimasi');
        $totalDisetujui = $perKelurahan->sum('total_disetujui');

        $perKelurahan = $this->paginateCollection($perKelurahan, $request, 15);

        return view('operator.bappeda.dashboard-kategori-kamus-kelurahan', compact(
            'kecamatan', 'perKelurahan', 'kategoriId', 'namaKategori', 'tahunAktif', 'totalUsulan', 'totalEstimasi', 'totalDisetujui'
        ));
    }

    public function detailKategoriKamusKelurahan(Request $request, $kelurahanId, $kategoriId)
    {
        $tenantId = $this->resolveTenantId();
        $tahunAktif = tahun_siklus_aktif();

        $kelurahan = Wilayah::where('tenant_id', $tenantId)->findOrFail($kelurahanId);
        $kecamatan = Wilayah::find($kelurahan->id_induk);
        $kategori = $kategoriId === 'null' ? null : \App\Models\KategoriItem::findOrFail($kategoriId);
        $namaKategori = $kategori ? $kategori->nama_kategori : 'Tanpa Kategori / Luar Kamus';

        $kampungs = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KAMPUNG')
            ->where('id_induk', $kelurahan->id)
            ->orderBy('nama')
            ->get();

        $perKampung = $kampungs->map(function($kam) use ($tenantId, $tahunAktif, $kategoriId) {
            $q = Usulan::where('tenant_id', $tenantId)->where('id_kampung', $kam->id)->where('tahun_siklus', $tahunAktif);
            $this->applyKategoriKamusFilter($q, $kategoriId);

            $kam->total_usulan = (clone $q)->count();
            $kam->total_estimasi = (clone $q)->sum(DB::raw($this->rumusEstimasiUsulanSql()));
            $kam->total_disetujui = (clone $q)->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)'));
            return $kam;
        })->values();

        $totalUsulan = $perKampung->sum('total_usulan');
        $totalEstimasi = $perKampung->sum('total_estimasi');
        $totalDisetujui = $perKampung->sum('total_disetujui');

        $perKampung = $this->paginateCollection($perKampung, $request, 15);

        return view('operator.bappeda.dashboard-kategori-kamus-kampung', compact(
            'kelurahan', 'kecamatan', 'perKampung', 'kategoriId', 'namaKategori', 'tahunAktif', 'totalUsulan', 'totalEstimasi', 'totalDisetujui'
        ));
    }

    public function detailKategoriKamusKampung(Request $request, $kampungId, $kategoriId)
    {
        $tenantId = $this->resolveTenantId();
        $tahunAktif = tahun_siklus_aktif();

        $kampung = Wilayah::where('tenant_id', $tenantId)->findOrFail($kampungId);
        $kelurahan = Wilayah::find($kampung->id_induk);
        $kecamatan = Wilayah::find($kelurahan->id_induk);
        $kategori = $kategoriId === 'null' ? null : \App\Models\KategoriItem::findOrFail($kategoriId);
        $namaKategori = $kategori ? $kategori->nama_kategori : 'Tanpa Kategori / Luar Kamus';

        // ✅ REUSE VIEW DASHBOARD-KATEGORI.BLADE.PHP YANG SUDAH ADA
        $query = Usulan::with(['kategoriItem', 'warga', 'itemKamus'])
            ->where('tenant_id', $tenantId)
            ->where('id_kampung', $kampung->id)
            ->where('tahun_siklus', $tahunAktif);

        $this->applyKategoriKamusFilter($query, $kategoriId);

        $usulans = $query->orderByDesc('created_at')->paginate(20)->withQueryString();

        $totalAnggaranUsulan = $usulans->sum(
            fn ($u) => $this->nilaiEstimasiUsulan($u)
        );
        $totalAnggaranDisetujui = $usulans->sum(function($u) {
            return ($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0);
        });

        // View ini membutuhkan: $kampung, $kelurahan, $kecamatan, $kategoriNama, $usulans
        return view('operator.bappeda.dashboard-kategori', compact(
            'kampung', 'kelurahan', 'kecamatan', 'namaKategori', 'usulans', 'tahunAktif', 'totalAnggaranUsulan', 'totalAnggaranDisetujui'
        ))->with('kategoriNama', $namaKategori); // Alias untuk view lama
    }    

    public function detailKecamatan(Request $request, $id)
    {
        $tenantId = $this->resolveTenantId();
        $tahunAktif = tahun_siklus_aktif();

        $kecamatan = Wilayah::where('tenant_id', $tenantId)->findOrFail($id);

        $kelurahans = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KELURAHAN')
            ->where('id_induk', $kecamatan->id)
            ->orderBy('nama')
            ->get();

        $idKelurahan = $kelurahans->pluck('id')->toArray();

        // ✅ 1. DATA PERGERAKAN WILAYAH (Per Kelurahan)
        $perKelurahan = $kelurahans->map(function($kel) use ($tenantId, $tahunAktif) {
            $usulanQuery = Usulan::where('tenant_id', $tenantId)
                ->where('id_wilayah', $kel->id)
                ->where('tahun_siklus', $tahunAktif);

            $kel->total_usulan = (clone $usulanQuery)->count();
            $kel->total_anggaran_usulan = (clone $usulanQuery)->sum(DB::raw($this->rumusEstimasiUsulanSql()));
            $kel->total_anggaran_disetujui = (clone $usulanQuery)->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)'));
            
            return $kel;
        });

        // ✅ 2. DATA PERGERAKAN SEKTORAL (Per Kategori Kamus)
        $usulanKec = Usulan::with('kategoriItem')
            ->where('tenant_id', $tenantId)
            ->whereIn('id_wilayah', $idKelurahan)
            ->where('tahun_siklus', $tahunAktif)
            ->get();

        $perKategori = $usulanKec->groupBy(function($item) {
            return $item->kategoriItem ? $item->kategoriItem->nama_kategori : 'Tanpa Kategori / Luar Kamus';
        })->map(function($group, $namaKategori) {
            return (object) [
                'id_kategori' => $group->first()->id_kategori_item, // ✅ WAJIB DITAMBAHKAN DI SINI
                'nama_kategori' => $namaKategori,
                'total_usulan' => $group->count(),
                'total_anggaran_usulan' => $group->sum(
                    fn ($u) => $this->nilaiEstimasiUsulan($u)
                ),
                'total_anggaran_disetujui' => $group->sum(function($u) {
                    return ($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0);
                })
            ];
        })->sortByDesc('total_usulan')->values();

        // Total Global Kecamatan
        $totalUsulan = (int) $perKelurahan->sum('total_usulan');
        $totalAnggaranUsulan = (float) $perKelurahan->sum('total_anggaran_usulan');
        $totalAnggaranDisetujui = (float) $perKelurahan->sum('total_anggaran_disetujui');

        $perKelurahan = $this->paginateCollection($perKelurahan, $request, 15);

        return view('operator.bappeda.dashboard-kecamatan', compact(
            'kecamatan', 'perKelurahan', 'perKategori', 'tahunAktif', 'totalUsulan', 'totalAnggaranUsulan', 'totalAnggaranDisetujui'
        ));
    }

    public function detailKelurahan(Request $request, $id)
    {
        $tenantId = $this->resolveTenantId();
        $tahunAktif = tahun_siklus_aktif();

        $kelurahan = Wilayah::where('tenant_id', $tenantId)->findOrFail($id);
        $kecamatan = Wilayah::find($kelurahan->id_induk);

        $konsep = KonsepKelurahan::where('id_wilayah', $kelurahan->id)
            ->where('tahun_siklus', $tahunAktif)
            ->first();

        $kampungs = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KAMPUNG')
            ->where('id_induk', $kelurahan->id)
            ->orderBy('nama')
            ->get();

        // ✅ 1. Data Tab Wilayah (Per Kampung)
        $perKampung = $kampungs->map(function($kam) use ($tenantId, $tahunAktif) {
            $usulanQuery = Usulan::where('tenant_id', $tenantId)
                ->where('id_kampung', $kam->id)
                ->where('tahun_siklus', $tahunAktif);

            $kam->total_usulan = (clone $usulanQuery)->count();
            $kam->total_anggaran_usulan = (clone $usulanQuery)->sum(DB::raw($this->rumusEstimasiUsulanSql()));
            $kam->total_anggaran_disetujui = (clone $usulanQuery)->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)'));
            
            return $kam;
        });

        // ✅ 2. Data Tab Kategori Kamus (Sektoral di Kelurahan ini)
        $usulanKel = Usulan::with('kategoriItem')
            ->where('tenant_id', $tenantId)
            ->where('id_wilayah', $kelurahan->id)
            ->where('tahun_siklus', $tahunAktif)
            ->get();

        $perKategori = $usulanKel->groupBy(function($item) {
            return $item->kategoriItem ? $item->kategoriItem->nama_kategori : 'Tanpa Kategori / Luar Kamus';
        })->map(function($group, $namaKategori) {
            return (object) [
                'id_kategori' => $group->first()->id_kategori_item, // ✅ Untuk link drill-down
                'nama_kategori' => $namaKategori,
                'total_usulan' => $group->count(),
                'total_anggaran_usulan' => $group->sum(
                    fn ($u) => $this->nilaiEstimasiUsulan($u)
                ),
                'total_anggaran_disetujui' => $group->sum(function($u) {
                    return ($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0);
                })
            ];
        })->sortByDesc('total_usulan')->values();

        // Total Global untuk KPI
        $usulanQuery = Usulan::where('tenant_id', $tenantId)->where('id_wilayah', $kelurahan->id)->where('tahun_siklus', $tahunAktif);
        $totalUsulan = $usulanQuery->count();
        $totalAnggaranUsulan = (clone $usulanQuery)->sum(DB::raw($this->rumusEstimasiUsulanSql()));
        $totalAnggaranDisetujui = (clone $usulanQuery)->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)'));

        $perKampung = $this->paginateCollection($perKampung, $request, 15);

        return view('operator.bappeda.dashboard-kelurahan', compact(
            'kelurahan', 'kecamatan', 'perKampung', 'perKategori', 'tahunAktif', 
            'totalUsulan', 'totalAnggaranUsulan', 'totalAnggaranDisetujui', 'konsep'
        ));
    }

    public function detailKampung(Request $request, $id)
    {
        $tenantId = $this->resolveTenantId();
        $tahunAktif = tahun_siklus_aktif();

        $kampung = Wilayah::where('tenant_id', $tenantId)->findOrFail($id);
        $kelurahan = Wilayah::find($kampung->id_induk);
        $kecamatan = Wilayah::find($kelurahan->id_induk);

        // ✅ 1. Data Tab Kategori Kamus (Sektoral di Kampung ini)
        $usulans = Usulan::with('kategoriItem')
            ->where('tenant_id', $tenantId)
            ->where('id_kampung', $kampung->id)
            ->where('tahun_siklus', $tahunAktif)
            ->get();

        $perKategori = $usulans->groupBy(function($item) {
            return $item->kategoriItem ? $item->kategoriItem->nama_kategori : 'Tanpa Kategori / Luar Kamus';
        })->map(function($group, $namaKategori) {
            return (object) [
                'id_kategori' => $group->first()->id_kategori_item, // ✅ Untuk link drill-down
                'nama_kategori' => $namaKategori,
                'total_usulan' => $group->count(),
                'total_anggaran_usulan' => $group->sum(
                    fn ($u) => $this->nilaiEstimasiUsulan($u)
                ),
                'total_anggaran_disetujui' => $group->sum(function($u) {
                    return ($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0);
                })
            ];
        })->sortByDesc('total_usulan')->values();

        // Total Global untuk KPI
        $totalUsulan = $usulans->count();
        $totalAnggaranUsulan = $usulans->sum(
            fn ($u) => $this->nilaiEstimasiUsulan($u)
        );
        $totalAnggaranDisetujui = $usulans->sum(function($u) {
            return ($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0);
        });

        $perKategori = $this->paginateCollection($perKategori, $request, 15);

        return view('operator.bappeda.dashboard-kampung', compact(
            'kampung', 'kelurahan', 'kecamatan', 'perKategori', 'tahunAktif', 'totalUsulan', 'totalAnggaranUsulan', 'totalAnggaranDisetujui'
        ));
    }
    
    public function detailKategori(Request $request, $id)
    {
        $tenantId = $this->resolveTenantId();
        $tahunAktif = tahun_siklus_aktif();

        $kampung = Wilayah::where('tenant_id', $tenantId)->findOrFail($id);
        $kelurahan = Wilayah::find($kampung->id_induk);
        $kecamatan = Wilayah::find($kelurahan->id_induk);

        $kategoriNama = $request->query('kategori', 'Tanpa Kategori / Luar Kamus');

        $query = Usulan::with(['kategoriItem', 'warga', 'itemKamus'])
            ->where('tenant_id', $tenantId)
            ->where('id_kampung', $kampung->id)
            ->where('tahun_siklus', $tahunAktif);

        // Filter berdasarkan nama kategori
        if ($kategoriNama === 'Tanpa Kategori / Luar Kamus') {
            $query->whereNull('id_kategori_item');
        } else {
            $query->whereHas('kategoriItem', function($q) use ($kategoriNama) {
                $q->where('nama_kategori', $kategoriNama);
            });
        }

        $usulans = $query->orderByDesc('created_at')->paginate(20)->withQueryString();

        $totalAnggaranUsulan = $usulans->sum(
    fn ($u) => $this->nilaiEstimasiUsulan($u)
);
        $totalAnggaranDisetujui = $usulans->sum(function($u) {
            return ($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0);
        });

        return view('operator.bappeda.dashboard-kategori', compact(
            'kampung', 'kelurahan', 'kecamatan', 'kategoriNama', 'usulans', 'tahunAktif', 'totalAnggaranUsulan', 'totalAnggaranDisetujui'
        ));
    }

    public function detailUsulan(Request $request, $id)
    {
        $tenantId = $this->resolveTenantId();
        
        $usulan = Usulan::with([
            'warga', 'itemKamus.kategori', 'wilayah.induk', 'kampung', // <-- Tambah 'kampung'
            'rekomendasiAi.itemKamus.kategori',
            'keputusanKewenangan.kriteria',
            'riwayatStatus',
            'penerusanSkpd.skpd',
            'penolakan', 'pertanyaanProgres'
        ])->where('tenant_id', $tenantId)->findOrFail($id);

        $usulan->wkt = \Illuminate\Support\Facades\DB::table('usulan')->where('id', $usulan->id)
            ->select(\Illuminate\Support\Facades\DB::raw('ST_AsText(COALESCE(lokasi_pekerjaan, lokasi_pelapor)) as wkt'))
            ->value('wkt');
            
        $editUsulanData = $usulan->toArray();
        $editUsulanData['sumber_usulan'] = $usulan->sumber_usulan?->value ?? 'WARGA';

        $allItems = \App\Models\ItemKamusUsulan::with('kategori')
            ->where('tahun_kamus', $usulan->tahun_siklus)
            ->where('aktif', true)
            ->orderBy('nama_item')
            ->get();
        $allSkpd = \App\Models\Skpd::orderBy('nama')->get();

        // ✅ TAMBAH: URL GeoJSON & Nama Wilayah
        $kodeTenant = strtolower(app()->bound('tenant') ? app('tenant')->kode_tenant : 'yog');
        $urlGeoKelurahan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kelurahan.geojson']);
        $urlGeoKecamatan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kecamatan.geojson']);
        $urlGeoKampung   = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kampung.geojson']);
        
        $namaKelurahan = $usulan->wilayah?->nama ?? '';
        $namaKecamatan = $usulan->wilayah?->induk?->nama ?? '';
        $namaKampung   = $usulan->kampung?->nama ?? '';

        $dprList = \App\Models\User::where('role', \App\Enums\Role::DPR)->orderBy('name')->get();

        // ✅ Dibatasi: Hanya mengambil kampung di bawah kelurahan usulan ini
        $kampungList = \App\Models\Wilayah::where('level', 'KAMPUNG')
            ->where('id_induk', $usulan->id_wilayah) // <-- Kunci di id_wilayah usulan
            ->orderBy('nama')
            ->get();
        
        return view('operator.bappeda.dashboard-detail-usulan', compact(
            'usulan', 'allItems', 'allSkpd', 'editUsulanData', 
            'urlGeoKelurahan', 'urlGeoKecamatan', 'urlGeoKampung',
            'namaKelurahan', 'namaKecamatan', 'namaKampung', 'dprList',
            'kampungList',
        ));
    }

    // =========================================================
    // CETAK PDF (Bappeda versi)
    // =========================================================

    public function cetakForm1(Request $request, int $kelurahanId)
    {
        $tenantId = $this->resolveTenantId();
        $tahunAktif = tahun_siklus_aktif();
        $tahun = (int) $request->query('tahun', $tahunAktif);

        $kelurahan = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KELURAHAN')
            ->findOrFail($kelurahanId);

        $konsep = KonsepKelurahan::with(['kampung', 'wilayah'])
            ->where('id_wilayah', $kelurahan->id)
            ->where('tahun_siklus', $tahun)
            ->first();

        if (! $konsep) {
            abort(404, "Konsep tahun {$tahun} tidak ditemukan untuk kelurahan ini.");
        }

        $isPastYear = $tahun < $tahunAktif;
        $isFinal = $konsep->status === StatusKonsep::DIVERIFIKASI_BAPPEDA;

        if (! $isPastYear && ! $isFinal) {
            abort(403, 'Form 1 hanya bisa dicetak setelah Konsep disetujui final oleh Bappeda, atau untuk tahun yang sudah lewat.');
        }

        $user = $this->buildMockUser($kelurahan, 'Operator ' . $kelurahan->nama);
        $wilayah = $kelurahan;

        $pdf = Pdf::loadView('operator.kelurahan.pdf.form1', compact('user', 'konsep', 'wilayah'))
            ->setPaper('a4', 'landscape');

        return $pdf->stream('Form-1-' . $tahun . '-' . str_replace(' ', '-', $kelurahan->nama) . '.pdf');
    }

    public function cetakForm2(Request $request, int $kelurahanId)
    {
        $tenantId = $this->resolveTenantId();
        $tahunAktif = tahun_siklus_aktif();
        $tahun = (int) $request->query('tahun', $tahunAktif);

        $kelurahan = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KELURAHAN')
            ->findOrFail($kelurahanId);

        $statusValid = [
            StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
            StatusUsulan::KEWENANGAN_KELURAHAN->value,
            StatusUsulan::KEWENANGAN_KECAMATAN->value,
            StatusUsulan::DITERUSKAN_KE_SKPD->value,
            StatusUsulan::DITINDAKLANJUTI->value,
            StatusUsulan::DITANGGAPI_BELUM_TINDAK->value,
        ];

        $allUsulans = Usulan::with(['itemKamus.kategori', 'penerusanSkpd.skpd', 'keputusanKewenangan'])
            ->where('tenant_id', $tenantId)
            ->where('id_wilayah', $kelurahan->id)
            ->where('tahun_siklus', $tahun)
            ->whereIn('status', $statusValid)
            ->orderBy('id_item_kamus')
            ->orderBy('created_at')
            ->get();

        $usulanWilayah = $allUsulans->filter(fn($u) => ($u->pembiayaan_kelurahan ?? 0) > 0);
        $usulanPd      = $allUsulans->filter(fn($u) => ($u->pembiayaan_pd ?? 0) > 0 || ($u->pembiayaan_lain ?? 0) > 0);

        $user = $this->buildMockUser($kelurahan, 'Operator ' . $kelurahan->nama);
        $wilayah = $kelurahan;

        $pdf = Pdf::loadView('operator.kelurahan.pdf.form2', compact('usulanWilayah', 'usulanPd', 'user', 'wilayah'))
            ->setPaper('a4', 'landscape');

        return $pdf->stream('Form-2-' . $tahun . '-' . str_replace(' ', '-', $kelurahan->nama) . '.pdf');
    }

    public function cetakForm22(Request $request, int $kelurahanId)
    {
        $tenantId = $this->resolveTenantId();
        $tahunAktif = tahun_siklus_aktif();
        $tahun = (int) $request->query('tahun', $tahunAktif);

        $kelurahan = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KELURAHAN')
            ->findOrFail($kelurahanId);

        $usulanLuarPagu = Usulan::with(['itemKamus', 'penerusanSkpd.skpd'])
            ->where('tenant_id', $tenantId)
            ->where('id_wilayah', $kelurahan->id)
            ->where('tahun_siklus', $tahun)
            ->where('is_luar_pagu', true)
            ->get();

        $usulanLuarKamus = Usulan::with(['penerusanSkpd.skpd'])
            ->where('tenant_id', $tenantId)
            ->where('id_wilayah', $kelurahan->id)
            ->where('tahun_siklus', $tahun)
            ->whereNull('id_item_kamus')
            ->where('is_luar_pagu', false)
            ->get();

        $user = $this->buildMockUser($kelurahan, 'Operator ' . $kelurahan->nama);
        $wilayah = $kelurahan;

        $pdf = Pdf::loadView('operator.kelurahan.pdf.form2-2', compact('usulanLuarPagu', 'usulanLuarKamus', 'user', 'wilayah'))
            ->setPaper('a4', 'landscape');

        return $pdf->stream('Form-2.2-' . $tahun . '-' . str_replace(' ', '-', $kelurahan->nama) . '.pdf');
    }

    public function cetakForm3(Request $request, int $kecamatanId)
    {
        $tenantId = $this->resolveTenantId();
        $tahunAktif = tahun_siklus_aktif();
        $tahun = (int) $request->query('tahun', $tahunAktif);

        $kecamatan = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KECAMATAN')
            ->findOrFail($kecamatanId);

        $kelurahans = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KELURAHAN')
            ->where('id_induk', $kecamatan->id)
            ->where('aktif', true)
            ->orderBy('nama')
            ->get();

        $statusValid = [
            StatusUsulan::KEWENANGAN_KELURAHAN->value, // ✅ Tambahan Baru
            StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
            StatusUsulan::DITERUSKAN_KE_SKPD->value,
            StatusUsulan::KEWENANGAN_KECAMATAN->value,
        ];

        $dataKelurahan = [];
        foreach ($kelurahans as $kel) {
            $konsep = KonsepKelurahan::where('id_wilayah', $kel->id)
                ->where('tahun_siklus', $tahun)
                ->first();

            $usulans = Usulan::with(['itemKamus', 'penerusanSkpd.skpd'])
                ->where('tenant_id', $tenantId)
                ->where('id_wilayah', $kel->id)
                ->where('tahun_siklus', $tahun)
                ->whereIn('status', $statusValid)
                ->orderBy('id_item_kamus')
                ->get();

            $dataKelurahan[] = [
                'kelurahan' => $kel,
                'konsep'    => $konsep,
                'usulans'   => $usulans,
            ];
        }

        $usulansKecamatan = Usulan::with(['itemKamus', 'penerusanSkpd.skpd'])
            ->where('tenant_id', $tenantId)
            ->where('id_wilayah', $kecamatan->id)
            ->where('tahun_siklus', $tahun)
            ->whereIn('status', $statusValid)
            ->orderBy('id_item_kamus')
            ->get();

        $user = $this->buildMockUser($kecamatan, 'Operator ' . $kecamatan->nama);
        $wilayah = $kecamatan;

        $pdf = Pdf::loadView('operator.kecamatan.pdf.form3', compact('user', 'dataKelurahan', 'usulansKecamatan', 'tahun', 'wilayah'))
            ->setPaper('a4', 'landscape');

        return $pdf->stream('Form-3-' . $tahun . '-' . str_replace(' ', '-', $kecamatan->nama) . '.pdf');
    }

    // =========================================================
    // HELPER
    // =========================================================

    private function paginateCollection($collection, Request $request, int $perPage = 15): LengthAwarePaginator
    {
        $page = (int) $request->input('page', 1);
        return new LengthAwarePaginator(
            $collection->forPage($page, $perPage)->values(),
            $collection->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );
    }

    private function buildMockUser(Wilayah $wilayah, string $name): User
    {
        $user = new User();
        $user->name = $name;
        $user->id_wilayah = $wilayah->id;
        $user->setRelation('wilayah', $wilayah);
        return $user;
    }

    public function petaUsulanBappeda($id)
    {
        $tenantId = $this->resolveTenantId();
        $usulan = Usulan::with(['wilayah.induk', 'kampung'])->where('tenant_id', $tenantId)->findOrFail($id);

        $lokasiWkt = \Illuminate\Support\Facades\DB::table('usulan')
            ->where('id', $usulan->id)
            ->select(\Illuminate\Support\Facades\DB::raw('COALESCE(ST_AsText(lokasi_pekerjaan), ST_AsText(lokasi_pelapor)) as wkt'))
            ->value('wkt');

        $kodeTenant = strtolower(app()->bound('tenant') ? app('tenant')->kode_tenant : 'yog');
        $urlGeoKelurahan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kelurahan.geojson']);
        $urlGeoKecamatan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kecamatan.geojson']);
        $urlGeoKampung   = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kampung.geojson']);

        $namaKampung   = $usulan->kampung?->nama ?? '';
        $namaKelurahan = $usulan->wilayah?->nama ?? '';
        $namaKecamatan = $usulan->wilayah?->induk?->nama ?? '';

        // Meminjam view iframe milik kecamatan karena logikanya sudah sama persis
        return view('operator.kecamatan.map-iframe', compact(
            'lokasiWkt', 'urlGeoKelurahan', 'urlGeoKecamatan', 'urlGeoKampung',
            'namaKelurahan', 'namaKecamatan', 'namaKampung'
        ));
    }

    public function petaFormBappeda()
    {
        // Meminjam view map-form (titik interaktif) milik kelurahan
        return view('operator.kelurahan.map-form-iframe');
    }

    public function updateInisiatif(Request $request)
    {
        $validated = $request->validate([
            'usulan_id' => 'required|exists:usulan,id',
            'sumber_usulan' => 'required|in:WARGA,KELURAHAN,KECAMATAN,POKIR',
            'nama_dprd' => 'nullable|string|max:150',
            'is_luar_kamus' => 'nullable|boolean',
            'nama_item_manual' => 'required_if:is_luar_kamus,true|nullable|string|max:255',
            'id_item_kamus' => 'required_if:is_luar_kamus,false|nullable|exists:item_kamus_usulan,id',
            'permasalahan' => 'required|string|min:10',
            'lokasi_pekerjaan_teks' => 'required|string|max:255',
            'lokasi_pelapor' => 'required|string',
            'volume_nilai' => 'required|numeric|min:1',
            'volume_satuan' => 'required|string|max:50',
            'uraian_kelompok_sasaran' => 'required|string|min:5',
            'sasaran_miskin' => 'nullable|boolean',
            'sasaran_difabel' => 'nullable|boolean',
            'sasaran_anak' => 'nullable|boolean',
            'sasaran_perempuan' => 'nullable|boolean',
            'sasaran_lansia' => 'nullable|boolean',
            'pembiayaan_kelurahan' => 'nullable|numeric|min:0',
            'pembiayaan_pd' => 'nullable|numeric|min:0',
            'pembiayaan_lain' => 'required_if:is_luar_kamus,true|nullable|numeric|min:0',
            'is_luar_pagu' => 'nullable|boolean',
            'is_pokir' => 'nullable|boolean',
            'id_dpr' => 'nullable|required_if:is_pokir,true|exists:users,id',
            'id_kampung' => 'nullable|exists:wilayah,id',
        ]);

        $tenantId = $this->resolveTenantId();
        $usulan = Usulan::where('tenant_id', $tenantId)->findOrFail($validated['usulan_id']);

        // ✅ VALIDASI MANUAL: Cek apakah kampung yang dipilih milik kelurahan usulan ini
        if (!empty($validated['id_kampung'])) {
            $isValidKampung = \App\Models\Wilayah::where('id', $validated['id_kampung'])
                ->where('level', 'KAMPUNG')
                ->where('id_induk', $usulan->id_wilayah) // Kunci ke kelurahan asal usulan
                ->exists();

            if (!$isValidKampung) {
                return response()->json([
                    'success' => false, 
                    'message' => 'Kampung yang dipilih tidak sesuai dengan kelurahan asal usulan ini.'
                ], 422);
            }
        }

        $item = $validated['id_item_kamus'] ? ItemKamusUsulan::find($validated['id_item_kamus']) : null;

        try {
            DB::transaction(function () use ($usulan, $validated, $item, $request) {
                // Update data form saja, tanpa mengubah status/keputusan kewenangan
                $usulan->update([
                    'sumber_usulan' => $validated['sumber_usulan'],
                    'id_item_kamus' => $item?->id,
                    'nama_item_manual' => $request->is_luar_kamus ? $validated['nama_item_manual'] : null,
                    'id_kategori_item' => $item?->id_kategori_item,
                    'permasalahan' => $validated['permasalahan'],
                    'contact_person' => $validated['nama_dprd'] ?? $usulan->contact_person,
                    'lokasi_pekerjaan_teks' => $validated['lokasi_pekerjaan_teks'],
                    'volume_nilai' => $validated['volume_nilai'],
                    'volume_satuan' => $validated['volume_satuan'],
                    'volume_teks' => $validated['volume_nilai'] . ' ' . $validated['volume_satuan'],
                    'uraian_kelompok_sasaran' => $validated['uraian_kelompok_sasaran'],
                    'sasaran_miskin' => $validated['sasaran_miskin'] ?? false,
                    'sasaran_difabel' => $validated['sasaran_difabel'] ?? false,
                    'sasaran_anak' => $validated['sasaran_anak'] ?? false,
                    'sasaran_perempuan' => $validated['sasaran_perempuan'] ?? false,
                    'sasaran_lansia' => $validated['sasaran_lansia'] ?? false,
                    'pembiayaan_kelurahan' => $validated['pembiayaan_kelurahan'] ?? 0,
                    'pembiayaan_pd' => $validated['pembiayaan_pd'] ?? 0,
                    'pembiayaan_lain' => $validated['pembiayaan_lain'] ?? 0,
                    'is_luar_pagu' => $request->boolean('is_luar_pagu'),
                    'is_pokir' => $request->boolean('is_pokir'),
                    'id_dpr' => $request->boolean('is_pokir') ? $validated['id_dpr'] : null,
                    'id_kampung' => $validated['id_kampung'] ?? null,
                ]);

                // Update koordinat peta
                // ✅ Paksa Update Koordinat via Raw Statement (Sama seperti Kelurahan)
                if (!empty($validated['lokasi_pelapor']) && str_contains($validated['lokasi_pelapor'], 'POINT')) {
                    DB::statement("UPDATE usulan SET lokasi_pekerjaan = ST_GeomFromText(?, 4326) WHERE id = ?", [
                        $validated['lokasi_pelapor'], 
                        $usulan->id
                    ]);
                }
                
                if ($item) {
                    $usulan->applySnapshotFromKamus($item);
                }

                // ✅ CATAT KE RIWAYAT STATUS
                RiwayatStatus::create([
                    'tenant_id' => $usulan->tenant_id,
                    'id_usulan' => $usulan->id,
                    'status_lama' => $usulan->status->value,
                    'status_baru' => $usulan->status->value,
                    'aktor' => auth()->id(),
                    'waktu' => now(),
                    'catatan' => 'Edit data usulan via Wizard oleh Bappeda',
                ]);
            });

            return response()->json([
                'success' => true, 
                'redirect_url' => route('dashboard.usulan', $usulan->id), 
                'message' => 'Usulan berhasil diperbarui.'
            ]);

        } catch (\Throwable $e) {
            \Log::error('Gagal update inisiatif Bappeda: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    private function getDataRingkasan($tenantId, $tahun)
    {
        $usulan = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahun)->get();

        $getKategori = function($u) {
            if (in_array($u->status->value, [StatusUsulan::USULAN_BARU->value, StatusUsulan::DIKEMBALIKAN_KE_WARGA->value])) return '0';
            if (is_null($u->id_item_kamus)) return 'IV';
            if ($u->is_luar_pagu) return 'III';
            if (in_array($u->status->value, [StatusUsulan::MASUK_REKAP_KOTA->value, StatusUsulan::SELESAI->value])) return 'V';
            if (in_array($u->status->value, [StatusUsulan::DITERUSKAN_KE_SKPD->value, StatusUsulan::DITINDAKLANJUTI->value, StatusUsulan::DITANGGAPI_BELUM_TINDAK->value])) return 'IIb';
            if (in_array($u->status->value, [StatusUsulan::KEWENANGAN_KECAMATAN->value, StatusUsulan::DITERUSKAN_KE_KECAMATAN->value])) return 'IIa';
            if (in_array($u->status->value, [StatusUsulan::KEWENANGAN_KELURAHAN->value, StatusUsulan::DIVERIFIKASI->value])) return 'I';
            return '0';
        };

        $global = [
            'I' => ['jumlah' => 0, 'estimasi' => 0, 'disetujui' => 0],
            'IIa' => ['jumlah' => 0, 'estimasi' => 0, 'disetujui' => 0],
            'IIb' => ['jumlah' => 0, 'estimasi' => 0, 'disetujui' => 0],
            'III' => ['jumlah' => 0, 'estimasi' => 0, 'disetujui' => 0],
            'IV' => ['jumlah' => 0, 'estimasi' => 0, 'disetujui' => 0],
            'V' => ['jumlah' => 0, 'estimasi' => 0, 'disetujui' => 0],
            '0' => ['jumlah' => 0, 'estimasi' => 0, 'disetujui' => 0],
        ];

        foreach ($usulan as $u) {
            $kat = $getKategori($u);
            $global[$kat]['jumlah']++;
            $global[$kat]['estimasi'] += $this->nilaiEstimasiUsulan($u);
            $global[$kat]['disetujui'] += ($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0);
        }

        $kecamatans = Wilayah::where('tenant_id', $tenantId)->where('level', 'KECAMATAN')->orderBy('nama')->get();
        $wilayahData = [];

        foreach ($kecamatans as $kec) {
            $kecUsulans = $usulan->filter(fn($u) => $u->wilayah?->id_induk == $kec->id);
            
            $kecStats = [
                'nama' => $kec->nama,
                'total_usulan' => $kecUsulans->count(),
                'total_estimasi' => $kecUsulans->sum(
                    fn ($u) => $this->nilaiEstimasiUsulan($u)
                ),
                'total_disetujui' => $kecUsulans->sum(fn($u) => ($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0)),
                'kat' => ['I'=>0, 'IIa'=>0, 'IIb'=>0, 'III'=>0, 'IV'=>0],
                'kelurahans' => []
            ];

            foreach ($kecUsulans as $u) {
                $kat = $getKategori($u);
                if (isset($kecStats['kat'][$kat])) {
                    $kecStats['kat'][$kat] += ($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0);
                }
            }

            $kelurahans = Wilayah::where('tenant_id', $tenantId)->where('level', 'KELURAHAN')->where('id_induk', $kec->id)->orderBy('nama')->get();
            foreach ($kelurahans as $kel) {
                $kelUsulans = $kecUsulans->filter(fn($u) => $u->id_wilayah == $kel->id);
                $kelStats = [
                    'nama' => $kel->nama,
                    'total_usulan' => $kelUsulans->count(),
                    'total_estimasi' => $kelUsulans->sum(
                        fn ($u) => $this->nilaiEstimasiUsulan($u)
                    ),
                    'total_disetujui' => $kelUsulans->sum(fn($u) => ($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0)),
                    'kat' => ['I'=>0, 'IIa'=>0, 'IIb'=>0, 'III'=>0, 'IV'=>0]
                ];
                foreach ($kelUsulans as $u) {
                    $kat = $getKategori($u);
                    if (isset($kelStats['kat'][$kat])) {
                        $kelStats['kat'][$kat] += ($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0);
                    }
                }
                if ($kelStats['total_usulan'] > 0) $kecStats['kelurahans'][] = $kelStats;
            }
            if ($kecStats['total_usulan'] > 0) $wilayahData[] = $kecStats;
        }

        return ['global' => $global, 'wilayahData' => $wilayahData];
    }

    private function getDataPergerakan($tenantId, $tahun)
    {
        $usulan = Usulan::with('kategoriItem')->where('tenant_id', $tenantId)->where('tahun_siklus', $tahun)->get();
        $totalKotaUsulan = $usulan->count();
        $totalKotaEstimasi = $usulan->sum(
            fn ($u) => $this->nilaiEstimasiUsulan($u)
        );
        $totalKotaDisetujui = $usulan->sum(fn($u) => ($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0));

        $kecamatans = Wilayah::where('tenant_id', $tenantId)->where('level', 'KECAMATAN')->orderBy('nama')->get();
        $wilayahData = [];

        foreach ($kecamatans as $kec) {
            $kecUsulans = $usulan->filter(fn($u) => $u->wilayah?->id_induk == $kec->id);
            $kecStats = [
                'nama' => $kec->nama,
                'total_usulan' => $kecUsulans->count(),
                'total_estimasi' => $kecUsulans->sum(
                    fn ($u) => $this->nilaiEstimasiUsulan($u)
                ),
                'total_disetujui' => $kecUsulans->sum(fn($u) => ($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0)),
                'persentase' => $totalKotaUsulan > 0 ? round(($kecUsulans->count() / $totalKotaUsulan) * 100, 2) : 0,
                'kelurahans' => []
            ];

            $kelurahans = Wilayah::where('tenant_id', $tenantId)->where('level', 'KELURAHAN')->where('id_induk', $kec->id)->orderBy('nama')->get();
            foreach ($kelurahans as $kel) {
                $kelUsulans = $kecUsulans->filter(fn($u) => $u->id_wilayah == $kel->id);
                $kelStats = [
                    'nama' => $kel->nama,
                    'total_usulan' => $kelUsulans->count(),
                                        'total_estimasi' => $kelUsulans->sum(
                        fn ($u) => $this->nilaiEstimasiUsulan($u)
                    ),
                    'total_disetujui' => $kelUsulans->sum(fn($u) => ($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0))
                ];
                if ($kelStats['total_usulan'] > 0) $kecStats['kelurahans'][] = $kelStats;
            }
            if ($kecStats['total_usulan'] > 0) $wilayahData[] = $kecStats;
        }

        $kategoriStats = $usulan->groupBy('id_kategori_item')->map(function($group) {
            return [
                'nama' => $group->first()->kategoriItem?->nama_kategori ?? 'Lainnya / Tanpa Kategori',
                'total_usulan' => $group->count(),
                'total_estimasi' => $group->sum(
                    fn ($u) => $this->nilaiEstimasiUsulan($u)
                ),
                'total_disetujui' => $group->sum(fn($u) => ($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0)),
            ];
        })->sortByDesc('total_usulan')->take(10)->values();

        return [
            'totalKotaUsulan' => $totalKotaUsulan, 'totalKotaEstimasi' => $totalKotaEstimasi, 
            'totalKotaDisetujui' => $totalKotaDisetujui, 'wilayahData' => $wilayahData, 'kategoriStats' => $kategoriStats
        ];
    }

    public function cetakRingkasanNarasi(Request $request)
    {
        $tenantId = $this->resolveTenantId();
        $tahun = (int) $request->query('tahun', tahun_siklus_aktif());
        $data = $this->getDataRingkasan($tenantId, $tahun);

        $topKategoriKode = collect($data['global'])->sortByDesc('disetujui')->keys()->first();
        $namaTopKategori = match($topKategoriKode) {
            'I' => 'Pagu Kelurahan', 'IIa' => 'Kewenangan Kecamatan', 'IIb' => 'Kewenangan SKPD',
            'III' => 'Luar Pagu Musrenbang', 'IV' => 'Luar Kamus', 'V' => 'Rekap Kota', default => 'Belum Diputuskan'
        };
        $topKecamatan = collect($data['wilayahData'])->sortByDesc('total_usulan')->first();
        $totalUsulan = array_sum(array_column($data['global'], 'jumlah'));
        $totalDisetujui = array_sum(array_column($data['global'], 'disetujui'));

        $tenant = app()->bound('tenant') ? app('tenant') : null;
        $konfigurasi = \App\Models\KonfigurasiSiklus::where('tahun_siklus', $tahun)->first();
        $pengaturanUmum = \App\Models\PengaturanUmum::where('tenant_id', $tenantId)->first();

        $kop = [
            'pemda' => $tenant->nama_pemda ?? 'Pemerintah Daerah',
            'opd' => $konfigurasi->nama_opd ?? 'Badan Perencanaan Pembangunan Daerah',
            'alamat' => $konfigurasi->alamat_opd ?? 'Setting alamat belum dilakukan',
            'tempat_ttd' => $konfigurasi->tempat_ttd ?? 'Yogyakarta',
            'nama_pejabat' => $konfigurasi->nama_pejabat ?? null,
            'nip_pejabat' => $konfigurasi->nip_pejabat ?? null,
            'logo_pemda' => $pengaturanUmum->logo_pemda_path ?? null,
            'aksara_jawa' => $pengaturanUmum->aksara_jawa_path ?? null,
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('operator.bappeda.pdf.ringkasan-narasi', compact('tahun', 'namaTopKategori', 'topKecamatan', 'totalUsulan', 'totalDisetujui', 'kop', 'pengaturanUmum'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream('Laporan-Ringkasan-Narasi-' . $tahun . '.pdf');
    }

    public function cetakRingkasanLampiran(Request $request)
    {
        $tenantId = $this->resolveTenantId();
        $tahun = (int) $request->query('tahun', tahun_siklus_aktif());
        $data = $this->getDataRingkasan($tenantId, $tahun);

        $tenant = app()->bound('tenant') ? app('tenant') : null;
        $konfigurasi = \App\Models\KonfigurasiSiklus::where('tahun_siklus', $tahun)->first();
        $pengaturanUmum = \App\Models\PengaturanUmum::where('tenant_id', $tenantId)->first();

        $kop = [
            'pemda' => $tenant->nama_pemda ?? 'Pemerintah Daerah',
            'opd' => $konfigurasi->nama_opd ?? 'Badan Perencanaan Pembangunan Daerah',
            'alamat' => $konfigurasi->alamat_opd ?? 'Setting alamat belum dilakukan',
            'tempat_ttd' => $konfigurasi->tempat_ttd ?? 'Yogyakarta',
            'nama_pejabat' => $konfigurasi->nama_pejabat ?? null,
            'nip_pejabat' => $konfigurasi->nip_pejabat ?? null,
            'logo_pemda' => $pengaturanUmum->logo_pemda_path ?? null,
            'aksara_jawa' => $pengaturanUmum->aksara_jawa_path ?? null,
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('operator.bappeda.pdf.ringkasan-lampiran', array_merge($data, compact('tahun', 'kop', 'pengaturanUmum')))
            ->setPaper('a4', 'landscape');

        return $pdf->stream('Lampiran-Ringkasan-' . $tahun . '.pdf');
    }

    public function cetakPergerakanNarasi(Request $request)
    {
        $tenantId = $this->resolveTenantId();
        $tahun = (int) $request->query('tahun', tahun_siklus_aktif());
        $data = $this->getDataPergerakan($tenantId, $tahun);

        $topKecamatan = collect($data['wilayahData'])->sortByDesc('total_usulan')->first();
        $topKategori = collect($data['kategoriStats'])->first();

        $tenant = app()->bound('tenant') ? app('tenant') : null;
        $konfigurasi = \App\Models\KonfigurasiSiklus::where('tahun_siklus', $tahun)->first();
        $pengaturanUmum = \App\Models\PengaturanUmum::where('tenant_id', $tenantId)->first();

        $kop = [
            'pemda' => $tenant->nama_pemda ?? 'Pemerintah Daerah',
            'opd' => $konfigurasi->nama_opd ?? 'Badan Perencanaan Pembangunan Daerah',
            'alamat' => $konfigurasi->alamat_opd ?? 'Setting alamat belum dilakukan',
            'tempat_ttd' => $konfigurasi->tempat_ttd ?? 'Yogyakarta',
            'nama_pejabat' => $konfigurasi->nama_pejabat ?? null,
            'nip_pejabat' => $konfigurasi->nip_pejabat ?? null,
            'logo_pemda' => $pengaturanUmum->logo_pemda_path ?? null,
            'aksara_jawa' => $pengaturanUmum->aksara_jawa_path ?? null,
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('operator.bappeda.pdf.pergerakan-narasi', array_merge($data, compact('tahun', 'topKecamatan', 'topKategori', 'kop', 'pengaturanUmum')))
            ->setPaper('a4', 'portrait');

        return $pdf->stream('Laporan-Pergerakan-Narasi-' . $tahun . '.pdf');
    }

    public function cetakPergerakanLampiran(Request $request)
    {
        $tenantId = $this->resolveTenantId();
        $tahun = (int) $request->query('tahun', tahun_siklus_aktif());
        $data = $this->getDataPergerakan($tenantId, $tahun);

        $tenant = app()->bound('tenant') ? app('tenant') : null;
        $konfigurasi = \App\Models\KonfigurasiSiklus::where('tahun_siklus', $tahun)->first();
        $pengaturanUmum = \App\Models\PengaturanUmum::where('tenant_id', $tenantId)->first();

        $kop = [
            'pemda' => $tenant->nama_pemda ?? 'Pemerintah Daerah',
            'opd' => $konfigurasi->nama_opd ?? 'Badan Perencanaan Pembangunan Daerah',
            'alamat' => $konfigurasi->alamat_opd ?? 'Setting alamat belum dilakukan',
            'tempat_ttd' => $konfigurasi->tempat_ttd ?? 'Yogyakarta',
            'nama_pejabat' => $konfigurasi->nama_pejabat ?? null,
            'nip_pejabat' => $konfigurasi->nip_pejabat ?? null,
            'logo_pemda' => $pengaturanUmum->logo_pemda_path ?? null,
            'aksara_jawa' => $pengaturanUmum->aksara_jawa_path ?? null,
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('operator.bappeda.pdf.pergerakan-lampiran', array_merge($data, compact('tahun', 'kop', 'pengaturanUmum')))
            ->setPaper('a4', 'landscape');

        return $pdf->stream('Lampiran-Pergerakan-' . $tahun . '.pdf');
    }
}