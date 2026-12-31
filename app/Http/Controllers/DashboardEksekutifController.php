<?php

namespace App\Http\Controllers;

use App\Models\Usulan;
use App\Models\RekapKota;
use App\Models\KategoriItem;
use App\Models\KonsepKelurahan;
use App\Models\KonsepKampung;
use App\Models\EvaluasiRelevansi;
use App\Models\VisiMisi;
use App\Models\PenerusanSkpd;
use App\Models\User;
use App\Models\Skpd;
use App\Models\Notifikasi;
use App\Models\LaporanRingkasan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class DashboardEksekutifController extends Controller
{
    // =========================================================================
    // METHOD UTAMA HALAMAN RINGKASAN (Live & Arsip)
    // =========================================================================
    public function ringkasan(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();

        // 1. Tangkap parameter tahun & versi dari URL
        $tahunPilih = (int) $request->query('tahun', $tahunAktif);
        $versiPilih = $request->query('versi');

        // 2. Cek ketersediaan data arsip (Laporan yang sudah dibekukan)
        $liveMode = $request->query('live') == 1; // Cek parameter live

        $queryArsip = \App\Models\LaporanRingkasan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunPilih)
            ->where('jenis_laporan', 'RINGKASAN');

        if ($liveMode) {
            $arsip = null; // Paksa mode Live, abaikan arsip
        } else {
            if ($versiPilih) {
                $arsip = (clone $queryArsip)->where('versi', $versiPilih)->first();
            } else {
                $arsip = (clone $queryArsip)->orderByDesc('versi')->first();
            }
        }

        // List semua versi untuk dropdown
        // TAMBAHKAN ->unique('versi') SEBAGAI PENGAMAN JIKA ADA DATA GANDA
        $listVersi = (clone $queryArsip)
            ->orderByDesc('versi')
            ->get(['versi', 'catatan_versi', 'created_at'])
            ->unique('versi');

        // Daftar tahun yang tersedia di database
        $tahunTersedia = \App\Models\Usulan::where('tenant_id', $tenantId)
            ->distinct()
            ->orderByDesc('tahun_siklus')
            ->pluck('tahun_siklus');

        if (!$tahunTersedia->contains($tahunAktif)) {
            $tahunTersedia->push($tahunAktif);
        }

        $isArsip = $arsip !== null;

        if ($isArsip) {
            // ARSIP: seluruh data harus berasal dari snapshot yang dibekukan.
            // Jangan mengambil data live sebagai baseline atau fallback.
            $kpiRaw = is_string($arsip->kpi_json)
                ? (json_decode($arsip->kpi_json, true) ?? [])
                : (array) ($arsip->kpi_json ?? []);

            $narasiRaw = is_string($arsip->narasi_json)
                ? (json_decode($arsip->narasi_json, true) ?? [])
                : (array) ($arsip->narasi_json ?? []);

            $data = $kpiRaw;

            // Narasi arsip tidak boleh digantikan narasi terbaru.
            $data['narasi'] = array_merge([
                'p1' => '',
                'p2' => '',
                'p3' => '',
                'p4' => '',
            ], array_filter($narasiRaw, fn($v) => $v !== null));

            // Data utama yang tidak tersedia dalam snapshot tetap ditandai null.
            // Tidak boleh diisi dengan hasil perhitungan dari database terbaru.
            foreach ([
                'totalUsulan',
                'totalEstimasiWarga',
                'totalPaguDisetujui',
                'diagnosisKualitas',
                'topIsu',
                'pctCountKel',
                'pctCountKec',
                'pctCountSkpd',
                'pctCountBelum',
                'pctEstKel',
                'pctEstKec',
                'pctEstSkpd',
                'pctEstBelum',
                'pctPaguKel',
                'pctPaguKec',
                'pctPaguSkpd',
                'pctPaguBelum',
                'totalKelurahan',
                'kelurahanDenganAspirasi',
                'kelurahanTanpaAspirasi',
                'daftarKelurahanTanpaUsulan',
                'persenCakupanKelurahan',
                'topKelurahan',
                'topKecamatan',
                'totalUsulanTop1Kelurahan',
                'totalUsulanTop3Kelurahan',
                'totalUsulanTop5Kelurahan',
                'persenTop1Kelurahan',
                'persenTop3Kelurahan',
                'persenTop5Kelurahan',
                'usulanTerpetakanKelurahan',
                'usulanTanpaWilayah',
                'usulanWilayahTidakValid',
                'persenPemetaanWilayah',
                'usulanBelumTerpetakan',
                'persenBelumTerpetakan',
                'selisihRekonsiliasiPemetaan',
                'totalCountTerklasifikasi',
                'rincianStatusBelumTerklasifikasi',
                'selisihRekonsiliasiJumlah',
                'statusRekonsiliasiJumlah',
                'totalEstimasiTerklasifikasi',
                'selisihRekonsiliasiEstimasi',
                'statusRekonsiliasiEstimasi',
                'totalPaguTerklasifikasi',
                'selisihRekonsiliasiPagu',
                'statusRekonsiliasiPagu',
            ] as $key) {
                if (!array_key_exists($key, $data)) {
                    $data[$key] = null;
                }
            }

            $data['topIsu'] = is_array($data['topIsu'])
                ? $data['topIsu']
                : [];

            // Penanda untuk membedakan arsip lengkap dan arsip versi lama.
            $data['arsipKlasifikasiLengkap'] = collect([
                'pctCountKel', 'pctCountKec', 'pctCountSkpd', 'pctCountBelum',
                'pctEstKel', 'pctEstKec', 'pctEstSkpd', 'pctEstBelum',
                'pctPaguKel', 'pctPaguKec', 'pctPaguSkpd', 'pctPaguBelum',
                'pctCountDitunda', 'pctEstDitunda', 'pctPaguDitunda',
                'pctCountKota', 'pctEstKota', 'pctPaguKota',
            ])->every(fn($key) => array_key_exists($key, $kpiRaw)
                && $kpiRaw[$key] !== null);

            // Pemeriksaan kelengkapan audit rekonsiliasi KPI.
            $data['arsipRekonsiliasiKpiLengkap'] = collect([
                'totalCountTerklasifikasi',
                'selisihRekonsiliasiJumlah',
                'statusRekonsiliasiJumlah',
                'totalEstimasiTerklasifikasi',
                'selisihRekonsiliasiEstimasi',
                'statusRekonsiliasiEstimasi',
                'totalPaguTerklasifikasi',
                'selisihRekonsiliasiPagu',
                'statusRekonsiliasiPagu',
                'countDitunda',
                'estDitunda',
                'paguDitunda',
                'pctCountDitunda',
                'pctEstDitunda',
                'pctPaguDitunda',
                'countKota',
                'estKota',
                'paguKota',
                'pctCountKota',
                'pctEstKota',
                'pctPaguKota',
            ])->every(fn($key) =>
                array_key_exists($key, $kpiRaw)
                && $kpiRaw[$key] !== null
            );

            // Pemeriksaan kelengkapan rincian status belum terklasifikasi.
            $data['arsipRincianStatusBelumLengkap'] =
            array_key_exists('countDitunda', $kpiRaw)
            && array_key_exists('rincianStatusBelumTerklasifikasi', $kpiRaw)
            && is_array($kpiRaw['rincianStatusBelumTerklasifikasi']);

            $data['arsipKualitasLengkap'] =
            array_key_exists('diagnosisKualitas', $kpiRaw)
            && is_array($kpiRaw['diagnosisKualitas']);

            $data['arsipKewilayahanLengkap'] =
            collect([
                'totalKelurahan',
                'kelurahanDenganAspirasi',
                'kelurahanTanpaAspirasi',
                'daftarKelurahanTanpaUsulan',
                'persenCakupanKelurahan',
                'topKelurahan',
                'topKecamatan',
                'totalUsulanTop1Kelurahan',
                'totalUsulanTop3Kelurahan',
                'totalUsulanTop5Kelurahan',
                'persenTop1Kelurahan',
                'persenTop3Kelurahan',
                'persenTop5Kelurahan',
                'usulanTerpetakanKelurahan',
                'usulanTanpaWilayah',
                'usulanWilayahTidakValid',
                'persenPemetaanWilayah',
                'usulanBelumTerpetakan',
                'persenBelumTerpetakan',
                'selisihRekonsiliasiPemetaan',
            ])->every(fn($key) => array_key_exists($key, $kpiRaw)
                && $kpiRaw[$key] !== null);
                $data['arsipSumberLengkap'] = collect([
                    'komposisiSumberUsulan',
                    'komposisiSumberTopKelurahan',
                    'totalSumberTercatat',
                    'selisihRekonsiliasiSumber',
                    'statusRekonsiliasiSumber',
                    'totalSumberTerklasifikasi',
                    'persenSumberTerklasifikasi',
                ])->every(fn($key) => array_key_exists($key, $kpiRaw)
                    && $kpiRaw[$key] !== null)
                    && is_array($kpiRaw['komposisiSumberUsulan'])
                    && is_array($kpiRaw['komposisiSumberTopKelurahan']);

                // Pemeriksaan kelengkapan audit komposisi sumber per kelurahan.
                $data['arsipAuditSumberKelurahanLengkap'] =
                is_array($kpiRaw['komposisiSumberTopKelurahan'] ?? null)
                && collect($kpiRaw['komposisiSumberTopKelurahan'])
                    ->every(fn($kelurahan) =>
                        is_array($kelurahan)
                        && array_key_exists('totalMenurutWilayah', $kelurahan)
                        && array_key_exists('selisihRekonsiliasi', $kelurahan)
                        && array_key_exists('statusRekonsiliasi', $kelurahan)
                    );
        } else {
            // LIVE: data dihitung dari database terkini.
            $data = $this->hitungDataRingkasan($tenantId, $tahunPilih);

            $data['narasi'] = array_merge([
                'p1' => '',
                'p2' => '',
                'p3' => '',
                'p4' => '',
            ], (array) ($data['narasi'] ?? []));

            $data['topIsu'] = is_array($data['topIsu'] ?? null)
                ? $data['topIsu']
                : [];

            $data['arsipKlasifikasiLengkap'] = true;
            $data['arsipKualitasLengkap'] = true;
            $data['arsipRekonsiliasiKpiLengkap'] = true;
            $data['arsipRincianStatusBelumLengkap'] = true;
            $data['arsipKewilayahanLengkap'] = true;
            $data['arsipSumberLengkap'] = true;
            $data['arsipAuditSumberKelurahanLengkap'] = true;
        }

        $data['tahunAktif'] = $tahunPilih;
        $data['isArsip'] = $isArsip;

        // 4. Ambil konfigurasi siklus (untuk cek tanggal musrenbang)
        $konfigurasi = \App\Models\KonfigurasiSiklus::untukTahun($tahunPilih);

        $namaPemda = $data['namaPemda'] ?? (tenant_aktif()?->nama_pemda ?? 'Pemerintah Daerah');
        $namaAplikasi = $data['namaAplikasi'] ?? (\App\Models\PengaturanUmum::getData($tenantId)->nama_aplikasi ?? 'AYO');

        return view('operator.eksekutif.ringkasan', array_merge($data, [
            'tahunTersedia' => $tahunTersedia,
            'tahunPilih' => $tahunPilih,
            'arsip' => $arsip,
            'listVersi' => $listVersi,
            'isArsip' => $isArsip,
            'jenisLaporan' => 'RINGKASAN',
            'konfigurasi' => $konfigurasi,
            'namaPemda' => $namaPemda,
            'namaAplikasi' => $namaAplikasi,
        ]));
    }

    // =========================================================================
    // METHOD HITUNG DATA (Menggantikan logika lama, dipanggil oleh Live/PDF/Bekukan)
    // =========================================================================
    private function hitungDataRingkasan($tenantId, $tahunAktif)
    {
        // --- 1. KLASIFIKASI STATUS DAN BREAKDOWN KPI ---

        $statusKel = [
            \App\Enums\StatusUsulan::USULAN_BARU->value,
            \App\Enums\StatusUsulan::DIVERIFIKASI->value,
            \App\Enums\StatusUsulan::KEWENANGAN_KELURAHAN->value,
            \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_KELURAHAN->value,
            \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_WARGA->value,
            \App\Enums\StatusUsulan::DITOLAK_KELURAHAN->value,
        ];

        $statusKec = [
            \App\Enums\StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
            \App\Enums\StatusUsulan::KEWENANGAN_KECAMATAN->value,
            \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value,
            \App\Enums\StatusUsulan::DITOLAK_KECAMATAN->value,
        ];

        $statusSkpd = [
            \App\Enums\StatusUsulan::DITERUSKAN_KE_SKPD->value,
            \App\Enums\StatusUsulan::PERPANJANGAN_SLA->value,
            \App\Enums\StatusUsulan::DITINDAKLANJUTI->value,
            \App\Enums\StatusUsulan::DITANGGAPI_BELUM_TINDAK->value,
            \App\Enums\StatusUsulan::BUKTI_PERLU_PERBAIKAN->value,
            //\App\Enums\StatusUsulan::MASUK_REKAP_KOTA->value,
            \App\Enums\StatusUsulan::SELESAI->value,
            \App\Enums\StatusUsulan::DITOLAK_SKPD->value,
            \App\Enums\StatusUsulan::LEWAT_SLA->value,
            \App\Enums\StatusUsulan::DIARSIPKAN->value,
        ];

        $statusDitunda = [
            \App\Enums\StatusUsulan::DITUNDA_SIKLUS_BERIKUT->value,
        ];

        $statusKota = [
            \App\Enums\StatusUsulan::MASUK_REKAP_KOTA->value,
        ];

        // Gabungan status yang sudah memiliki kelompok.
        $statusTerklasifikasi = array_merge(
            $statusKel,
            $statusKec,
            $statusSkpd,
            $statusKota,
            $statusDitunda
        );

        $rumusEstimasi = "(CASE
            WHEN sumber_usulan = 'WARGA'
                AND COALESCE(estimasi_harga_warga, 0) > 0
                THEN estimasi_harga_warga

            WHEN sumber_usulan IN ('KELURAHAN', 'KECAMATAN')
                AND COALESCE(estimasi_harga_operator, 0) > 0
                THEN estimasi_harga_operator

            ELSE (
                COALESCE(volume_nilai,0) *
                (
                    (COALESCE(harga_satuan_min_snapshot,0) +
                    COALESCE(harga_satuan_max_snapshot,0)) / 2
                )
            )
        END)";

        $rumusPagu = "COALESCE(pembiayaan_kelurahan,0)
            + COALESCE(pembiayaan_pd,0)
            + COALESCE(pembiayaan_lain,0)";

        $baseQuery = \App\Models\Usulan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif);

        // --- AGREGASI KEWENANGAN SUBSTANTIF ---
        // Berdasarkan keputusan kewenangan terakhir,
        // bukan semata-mata status proses.
        $ringkasanKewenanganSubstantif = app(
            \App\Services\KlasifikasiRingkasanService::class
        )->ringkasanKewenangan($tenantId, $tahunAktif);

        // --- RINCIAN AUDIT ESTIMASI DAN PEMBIAYAAN ---
        $rincianSelisihPembiayaan = app(
            \App\Services\KlasifikasiRingkasanService::class
        )->rincianSelisihPembiayaan($tenantId, $tahunAktif);

        $totalUsulan = (clone $baseQuery)->count();

        $totalEstimasiWarga = (clone $baseQuery)
            ->sum(DB::raw($rumusEstimasi));

        $totalPaguDisetujui = (clone $baseQuery)
            ->sum(DB::raw($rumusPagu));

        // Hitung jumlah aspirasi per kelompok.
        $countKel = (clone $baseQuery)
            ->whereIn('status', $statusKel)->count();

        $countKec = (clone $baseQuery)
            ->whereIn('status', $statusKec)->count();

        $countSkpd = (clone $baseQuery)
            ->whereIn('status', $statusSkpd)->count();

        $countKota = (clone $baseQuery)
            ->whereIn('status', $statusKota)->count();

        $countDitunda = (clone $baseQuery)
            ->whereIn('status', $statusDitunda)->count();

        // Status yang belum memiliki klasifikasi tetap dihitung.
        $countBelum = (clone $baseQuery)
            ->where(function ($query) use ($statusTerklasifikasi) {
                $query->whereNotIn('status', $statusTerklasifikasi)
                    ->orWhereNull('status');
            })
            ->count();

        // Hitung nilai estimasi per kelompok.
        $estKel = (clone $baseQuery)
            ->whereIn('status', $statusKel)
            ->sum(DB::raw($rumusEstimasi));

        $estKec = (clone $baseQuery)
            ->whereIn('status', $statusKec)
            ->sum(DB::raw($rumusEstimasi));

        $estSkpd = (clone $baseQuery)
            ->whereIn('status', $statusSkpd)
            ->sum(DB::raw($rumusEstimasi));

        $estKota = (clone $baseQuery)
            ->whereIn('status', $statusKota)
            ->sum(DB::raw($rumusEstimasi));

        $estDitunda = (clone $baseQuery)
            ->whereIn('status', $statusDitunda)
            ->sum(DB::raw($rumusEstimasi));

        $estBelum = (clone $baseQuery)
            ->where(function ($query) use ($statusTerklasifikasi) {
                $query->whereNotIn('status', $statusTerklasifikasi)
                    ->orWhereNull('status');
            })
            ->sum(DB::raw($rumusEstimasi));

        // Hitung nilai pembiayaan tercatat per kelompok.
        $paguKel = (clone $baseQuery)
            ->whereIn('status', $statusKel)
            ->sum(DB::raw($rumusPagu));

        $paguKec = (clone $baseQuery)
            ->whereIn('status', $statusKec)
            ->sum(DB::raw($rumusPagu));

        $paguSkpd = (clone $baseQuery)
            ->whereIn('status', $statusSkpd)
            ->sum(DB::raw($rumusPagu));

        $paguKota = (clone $baseQuery)
            ->whereIn('status', $statusKota)
            ->sum(DB::raw($rumusPagu));

        $paguDitunda = (clone $baseQuery)
            ->whereIn('status', $statusDitunda)
            ->sum(DB::raw($rumusPagu));

        $paguBelum = (clone $baseQuery)
            ->where(function ($query) use ($statusTerklasifikasi) {
                $query->whereNotIn('status', $statusTerklasifikasi)
                    ->orWhereNull('status');
            })
            ->sum(DB::raw($rumusPagu));

        // --- RINCIAN STATUS BELUM TERKLASIFIKASI ---
        $rekapStatusBelum = (clone $baseQuery)
        ->where(function ($query) use ($statusTerklasifikasi) {
            $query->whereNotIn('status', $statusTerklasifikasi)
                ->orWhereNull('status');
        })
        ->select('status')
        ->selectRaw('
            COUNT(*) AS total,
            SUM(' . $rumusEstimasi . ') AS total_estimasi,
            SUM(' . $rumusPagu . ') AS total_pembiayaan
        ')
        ->groupBy('status')
        ->orderByDesc('total')
        ->get();

        $rincianStatusBelumTerklasifikasi = $rekapStatusBelum
        ->map(function ($item) {
            $status = $item->status;

            $enumStatus = is_string($status)
                ? \App\Enums\StatusUsulan::tryFrom($status)
                : null;

            return [
                'kode' => $status ?? 'NULL',
                'nama' => $enumStatus
                    ? $enumStatus->label()
                    : ($status === null
                        ? 'Status kosong (NULL)'
                        : 'Status tidak dikenali'),
                'total' => (int) $item->total,
                'estimasi' => (float) $item->total_estimasi,
                'pembiayaan' => (float) $item->total_pembiayaan,
            ];
        })
        ->values()
        ->toArray();

        // --- REKONSILIASI KLASIFIKASI KPI ---
        // Rekonsiliasi jumlah usulan.
        $totalCountTerklasifikasi =
        $countKel + $countKec + $countSkpd + $countKota + $countDitunda + $countBelum;

        $selisihRekonsiliasiJumlah =
        $totalUsulan - $totalCountTerklasifikasi;

        // Rekonsiliasi estimasi biaya.
        $totalEstimasiTerklasifikasi =
        $estKel + $estKec + $estSkpd + $estKota + $estDitunda + $estBelum;

        $selisihRekonsiliasiEstimasi = round(
        (float) $totalEstimasiWarga - (float) $totalEstimasiTerklasifikasi,
        2
        );

        // Rekonsiliasi pembiayaan tercatat.
        $totalPaguTerklasifikasi =
        $paguKel + $paguKec + $paguSkpd + $paguKota + $paguDitunda + $paguBelum;

        $selisihRekonsiliasiPagu = round(
        (float) $totalPaguDisetujui - (float) $totalPaguTerklasifikasi,
        2
        );

        // Status audit masing-masing KPI.
        $statusRekonsiliasiJumlah =
        $selisihRekonsiliasiJumlah === 0 ? 'SESUAI' : 'SELISIH';

        $statusRekonsiliasiEstimasi =
        $selisihRekonsiliasiEstimasi == 0.0 ? 'SESUAI' : 'SELISIH';

        $statusRekonsiliasiPagu =
        $selisihRekonsiliasiPagu == 0.0 ? 'SESUAI' : 'SELISIH';

        // Persentase dihitung secara independen.
        // Tidak ada lagi pemaksaan persentase SKPD menjadi sisa 100%.
        $hitungPersen = function ($nilai, $total) {
            return $total > 0
                ? round(($nilai / $total) * 100, 1)
                : 0;
        };

        $pctCountKel = $hitungPersen($countKel, $totalUsulan);
        $pctCountKec = $hitungPersen($countKec, $totalUsulan);
        $pctCountSkpd = $hitungPersen($countSkpd, $totalUsulan);
        $pctCountKota = $hitungPersen($countKota, $totalUsulan);
        $pctCountDitunda = $hitungPersen($countDitunda, $totalUsulan);
        $pctCountBelum = $hitungPersen($countBelum, $totalUsulan);

        $pctEstKel = $hitungPersen($estKel, $totalEstimasiWarga);
        $pctEstKec = $hitungPersen($estKec, $totalEstimasiWarga);
        $pctEstSkpd = $hitungPersen($estSkpd, $totalEstimasiWarga);
        $pctEstKota = $hitungPersen($estKota, $totalEstimasiWarga);
        $pctEstDitunda = $hitungPersen($estDitunda, $totalEstimasiWarga);
        $pctEstBelum = $hitungPersen($estBelum, $totalEstimasiWarga);

        $pctPaguKel = $hitungPersen($paguKel, $totalPaguDisetujui);
        $pctPaguKec = $hitungPersen($paguKec, $totalPaguDisetujui);
        $pctPaguSkpd = $hitungPersen($paguSkpd, $totalPaguDisetujui);
        $pctPaguKota = $hitungPersen($paguKota, $totalPaguDisetujui);
        $pctPaguDitunda = $hitungPersen($paguDitunda, $totalPaguDisetujui);
        $pctPaguBelum = $hitungPersen($paguBelum, $totalPaguDisetujui);

        $topIsuQuery = \App\Models\Usulan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif)
            ->select('nama_item_snapshot', DB::raw('count(*) as total'))
            ->whereNotNull('nama_item_snapshot')
            ->groupBy('nama_item_snapshot')
            ->orderByDesc('total')
            ->take(5)
            ->get();

        $topIsu = $topIsuQuery->map(fn($i) => [
            'nama_item_snapshot' => $i->nama_item_snapshot,
            'total' => (int) $i->total
        ])->toArray();

        // --- ANALISIS PENGULANGAN JENIS ASPIRASI LINTAS SIKLUS ---
        // Pencocokan menggunakan nama_item_snapshot yang sama persis.
        // Ini menunjukkan pengulangan jenis aspirasi, bukan kepastian
        // bahwa substansi dan lokasi masalahnya identik.

        $namaTopIsu = collect($topIsu)
        ->pluck('nama_item_snapshot')
        ->filter(fn($nama) => is_string($nama) && trim($nama) !== '')
        ->values();

        $riwayatIsu = collect();

        if ($namaTopIsu->isNotEmpty()) {
        $riwayatIsu = \App\Models\Usulan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', '<', $tahunAktif)
            ->whereIn('nama_item_snapshot', $namaTopIsu)
            ->select('nama_item_snapshot')
            ->selectRaw('
                COUNT(*) AS total_sebelumnya,
                COUNT(DISTINCT tahun_siklus) AS jumlah_siklus_sebelumnya,
                MAX(tahun_siklus) AS tahun_terakhir_muncul
            ')
            ->groupBy('nama_item_snapshot')
            ->get()
            ->keyBy('nama_item_snapshot');
        }

        $topIsu = collect($topIsu)->map(function ($isu) use ($riwayatIsu) {
        $riwayat = $riwayatIsu->get($isu['nama_item_snapshot']);

        return array_merge($isu, [
            'totalSebelumnya' => (int) ($riwayat->total_sebelumnya ?? 0),
            'jumlahSiklusSebelumnya' => (int) ($riwayat->jumlah_siklus_sebelumnya ?? 0),
            'tahunTerakhirMuncul' => $riwayat
                ? (int) $riwayat->tahun_terakhir_muncul
                : null,
        ]);
        })->toArray();

        // --- 2. TAMBAHAN BARU: Data untuk narasi P1-P4 ---
        $namaPemda = tenant_aktif()?->nama_pemda ?? 'Pemerintah Daerah';
        $namaAplikasi = \App\Models\PengaturanUmum::getData($tenantId)->nama_aplikasi ?? 'AYO';

        $countWarga = (clone $baseQuery)->where(function($q) {
            $q->where('sumber_usulan', \App\Enums\SumberUsulan::WARGA->value)->orWhereNull('sumber_usulan');
        })->count();
        $countOperator = $totalUsulan - $countWarga;
        $pctWarga = $totalUsulan > 0 ? round(($countWarga / $totalUsulan) * 100, 1) : 0;
        $pctOperator = $totalUsulan > 0 ? round(($countOperator / $totalUsulan) * 100, 1) : 0;

        $persenTop5 = $totalUsulan > 0 ? round((collect($topIsu)->sum('total') / $totalUsulan) * 100, 1) : 0;

        $khususRaw = (clone $baseQuery)->select([
            DB::raw("COUNT(CASE WHEN sasaran_lansia THEN 1 END) as n_lansia"),
            DB::raw("COUNT(CASE WHEN sasaran_perempuan THEN 1 END) as n_perempuan"),
            DB::raw("COUNT(CASE WHEN sasaran_anak THEN 1 END) as n_anak"),
            DB::raw("COUNT(CASE WHEN sasaran_difabel THEN 1 END) as n_difabel"),
            DB::raw("COUNT(CASE WHEN sasaran_miskin THEN 1 END) as n_miskin"),
            DB::raw("SUM(CASE WHEN sasaran_lansia THEN {$rumusEstimasi} ELSE 0 END) as est_lansia"),
            DB::raw("SUM(CASE WHEN sasaran_perempuan THEN {$rumusEstimasi} ELSE 0 END) as est_perempuan"),
            DB::raw("SUM(CASE WHEN sasaran_anak THEN {$rumusEstimasi} ELSE 0 END) as est_anak"),
            DB::raw("SUM(CASE WHEN sasaran_difabel THEN {$rumusEstimasi} ELSE 0 END) as est_difabel"),
            DB::raw("SUM(CASE WHEN sasaran_miskin THEN {$rumusEstimasi} ELSE 0 END) as est_miskin"),
            DB::raw("SUM(CASE WHEN (sasaran_lansia OR sasaran_perempuan OR sasaran_anak OR sasaran_difabel OR sasaran_miskin) THEN {$rumusEstimasi} ELSE 0 END) as total_est_khusus"),
            DB::raw("SUM(CASE WHEN (sasaran_lansia OR sasaran_perempuan OR sasaran_anak OR sasaran_difabel OR sasaran_miskin) THEN {$rumusPagu} ELSE 0 END) as total_pagu_khusus"),
        ])->first();

        $totalUsulanKhusus = (clone $baseQuery)->where(function($q) {
            $q->where('sasaran_lansia', true)->orWhere('sasaran_perempuan', true)->orWhere('sasaran_anak', true)
              ->orWhere('sasaran_difabel', true)->orWhere('sasaran_miskin', true);
        })->count();
        $pctKhusus = $totalUsulan > 0 ? round(($totalUsulanKhusus / $totalUsulan) * 100, 1) : 0;

        // --- ANALISIS CAKUPAN DAN SEBARAN ASPIRASI PER KELURAHAN ---
        // Denominator menggunakan seluruh kelurahan aktif.
        // Setiap usulan dihitung berdasarkan id_wilayah.
        // id_wilayah pada usulan harus menunjuk ke wilayah level KELURAHAN.

        $rekapAspirasiKelurahan = (clone $baseQuery)
            ->whereNotNull('id_wilayah')
            ->select('id_wilayah', DB::raw('COUNT(*) AS total'))
            ->groupBy('id_wilayah');

        $dataKelurahan = \App\Models\Wilayah::query()
            ->where('wilayah.tenant_id', $tenantId)
            ->where('wilayah.level', 'KELURAHAN')
            ->where('wilayah.aktif', true)
            ->leftJoinSub(
                $rekapAspirasiKelurahan,
                'rekap_kelurahan',
                function ($join) {
                    $join->on('wilayah.id', '=', 'rekap_kelurahan.id_wilayah');
                }
            )
            ->select(
                'wilayah.id',
                'wilayah.nama',
                DB::raw('COALESCE(rekap_kelurahan.total, 0) AS total')
            )
            ->orderByDesc('total')
            ->orderBy('wilayah.nama')
            ->get()
            ->map(fn($k) => [
                'id' => (int) $k->id,
                'nama' => $k->nama,
                'total' => (int) $k->total,
            ]);

        $totalKelurahan = $dataKelurahan->count();

        $kelurahanDenganAspirasi = $dataKelurahan
            ->where('total', '>', 0)
            ->count();

        $kelurahanTanpaAspirasi = $totalKelurahan - $kelurahanDenganAspirasi;

        // Daftar kelurahan aktif yang belum memiliki usulan tercatat.
        $daftarKelurahanTanpaUsulan = $dataKelurahan
        ->where('total', 0)
        ->pluck('nama')
        ->values()
        ->toArray();

        // --- AUDIT KETERPETaan USULAN KE KELURAHAN ---
        // Jumlah usulan yang berhasil dipetakan ke kelurahan aktif.
        $usulanTerpetakanKelurahan = (int) $dataKelurahan->sum('total');

        // Usulan yang tidak memiliki referensi wilayah.
        $usulanTanpaWilayah = (clone $baseQuery)
            ->whereNull('id_wilayah')
            ->count();

        // Usulan dengan referensi wilayah yang tidak cocok dengan
        // kelurahan aktif milik tenant yang sedang dianalisis.
        $usulanWilayahTidakValid = (clone $baseQuery)
            ->whereNotNull('id_wilayah')
            ->whereNotExists(function ($query) use ($tenantId) {
                $query->select(DB::raw(1))
                    ->from('wilayah as w')
                    ->whereColumn('w.id', 'usulan.id_wilayah')
                    ->where('w.tenant_id', $tenantId)
                    ->where('w.level', 'KELURAHAN')
                    ->where('w.aktif', true);
            })
            ->count();

        $persenPemetaanWilayah = $totalUsulan > 0
            ? round(($usulanTerpetakanKelurahan / $totalUsulan) * 100, 1)
            : 0;

        // --- REKONSILIASI KETERPETAAN SELURUH USULAN ---
        // Gabungan usulan yang belum berhasil dipetakan.
        $usulanBelumTerpetakan =
        $usulanTanpaWilayah + $usulanWilayahTidakValid;

        $persenBelumTerpetakan = $totalUsulan > 0
        ? round(($usulanBelumTerpetakan / $totalUsulan) * 100, 1)
        : 0;

        // Nilai ideal harus nol.
        // Nilai selain nol menunjukkan ada ketidaksesuaian perhitungan.
        $selisihRekonsiliasiPemetaan = $totalUsulan - (
        $usulanTerpetakanKelurahan
        + $usulanTanpaWilayah
        + $usulanWilayahTidakValid
        );

        $persenCakupanKelurahan = $totalKelurahan > 0
            ? round(($kelurahanDenganAspirasi / $totalKelurahan) * 100, 1)
            : 0;

        $topKelurahan = $dataKelurahan
            ->where('total', '>', 0)
            ->take(5)
            ->values()
            ->map(fn($k) => [
                'nama' => $k['nama'],
                'total' => $k['total'],
            ])
            ->toArray();

        // --- ANALISIS KONSENTRASI USULAN ANTAR-KELURAHAN ---
        // Persentase dihitung terhadap seluruh usulan tahun berjalan,
        // bukan hanya usulan yang berhasil dipetakan ke kelurahan.
        $totalUsulanTop1Kelurahan = $dataKelurahan
        ->where('total', '>', 0)
        ->take(1)
        ->sum('total');

        $totalUsulanTop3Kelurahan = $dataKelurahan
        ->where('total', '>', 0)
        ->take(3)
        ->sum('total');

        $totalUsulanTop5Kelurahan = $dataKelurahan
        ->where('total', '>', 0)
        ->take(5)
        ->sum('total');

        $persenTop1Kelurahan = $totalUsulan > 0
        ? round(($totalUsulanTop1Kelurahan / $totalUsulan) * 100, 1)
        : 0;

        $persenTop3Kelurahan = $totalUsulan > 0
        ? round(($totalUsulanTop3Kelurahan / $totalUsulan) * 100, 1)
        : 0;

        $persenTop5Kelurahan = $totalUsulan > 0
        ? round(($totalUsulanTop5Kelurahan / $totalUsulan) * 100, 1)
        : 0;

        // Rekapitulasi usulan per kemantren.
        // Setiap usulan dihubungkan melalui kelurahan induknya.
        $topKecamatan = (clone $baseQuery)
            ->whereNotNull('id_wilayah')
            ->select('id_wilayah', DB::raw('COUNT(*) AS total'))
            ->with('wilayah:id,nama,id_induk,level')
            ->groupBy('id_wilayah')
            ->get()
            ->groupBy(fn($u) => $u->wilayah?->induk?->nama ?? 'Tidak Diketahui')
            ->map(fn($group) => $group->sum('total'))
            ->sortDesc()
            ->take(3)
            ->map(fn($total, $nama) => [
                'nama' => $nama,
                'total' => (int) $total,
            ])
            ->values()
            ->toArray();

        // --- ANALISIS KOMPOSISI SUMBER USULAN ---
        // Nilai NULL mengikuti klasifikasi lama sebagai WARGA.
        // Nilai kosong atau nilai di luar kategori resmi dicatat
        // sebagai TIDAK TERKLASIFIKASI agar tidak hilang dari analisis.
        $rumusSumberUsulan = "
            CASE
                WHEN sumber_usulan IS NULL THEN 'WARGA'
                WHEN BTRIM(COALESCE(sumber_usulan, '')) = ''
                    THEN 'TIDAK TERKLASIFIKASI'
                WHEN sumber_usulan IN (
                    'WARGA',
                    'KELURAHAN',
                    'KECAMATAN',
                    'POKIR',
                    'SKPD_INISIATIF'
                )
                    THEN sumber_usulan
                ELSE 'TIDAK TERKLASIFIKASI'
            END
        ";

        // Komposisi sumber dari seluruh usulan, termasuk yang
        // belum berhasil dipetakan ke kelurahan.
        $rekapSumberUsulan = (clone $baseQuery)
            ->selectRaw("
                {$rumusSumberUsulan} AS sumber,
                COUNT(*) AS total
            ")
            ->groupByRaw($rumusSumberUsulan)
            ->orderByDesc('total')
            ->get();

        $komposisiSumberUsulan = $rekapSumberUsulan
            ->map(fn($item) => [
                'sumber' => $item->sumber,
                'total' => (int) $item->total,
                'persen' => $totalUsulan > 0
                    ? round(((int) $item->total / $totalUsulan) * 100, 1)
                    : 0,
            ])
            ->values()
            ->toArray();

        // --- REKONSILIASI KOMPOSISI SUMBER USULAN ---
        // Jumlah seluruh kategori sumber, termasuk yang tidak terklasifikasi.
        $totalSumberTercatat = (int) collect($komposisiSumberUsulan)
            ->sum('total');

        // Selisih ideal harus nol.
        $selisihRekonsiliasiSumber =
            $totalUsulan - $totalSumberTercatat;

        // Status rekonsiliasi.
        $statusRekonsiliasiSumber =
            $selisihRekonsiliasiSumber === 0
                ? 'SESUAI'
                : 'SELISIH';

        // Persentase kategori sumber yang berhasil dikenali.
        $totalSumberTerklasifikasi = (int) collect($komposisiSumberUsulan)
            ->where('sumber', '!=', 'TIDAK TERKLASIFIKASI')
            ->sum('total');

        $persenSumberTerklasifikasi = $totalUsulan > 0
            ? round(
                ($totalSumberTerklasifikasi / $totalUsulan) * 100,
                1
            )
            : 0;

        // Ambil ID lima kelurahan dengan jumlah usulan terbanyak.
        $idTopKelurahan = $dataKelurahan
            ->where('total', '>', 0)
            ->take(5)
            ->pluck('id')
            ->values()
            ->all();

        // Rincian sumber pada lima kelurahan tersebut.
        // Hanya usulan yang benar-benar terpetakan ke kelurahan
        // aktif milik tenant yang sedang dianalisis.
        $rumusSumberUsulanU = str_replace(
            'sumber_usulan',
            'u.sumber_usulan',
            $rumusSumberUsulan
        );

        $rekapSumberTopKelurahan = collect();

        if (!empty($idTopKelurahan)) {
            $rekapSumberTopKelurahan = DB::table('usulan as u')
                ->join('wilayah as w', 'w.id', '=', 'u.id_wilayah')
                ->where('u.tenant_id', $tenantId)
                ->where('u.tahun_siklus', $tahunAktif)
                ->where('w.tenant_id', $tenantId)
                ->where('w.level', 'KELURAHAN')
                ->where('w.aktif', true)
                ->whereIn('w.id', $idTopKelurahan)
                ->select(
                    'w.id as id_wilayah',
                    'w.nama as nama_kelurahan'
                )
                ->selectRaw("
                    {$rumusSumberUsulanU} AS sumber,
                    COUNT(*) AS total
                ")
                ->groupBy('w.id', 'w.nama')
                ->groupByRaw($rumusSumberUsulanU)
                ->orderBy('w.nama')
                ->orderByDesc('total')
                ->get();
        }

        // Indeks jumlah usulan per kelurahan sebagai pembanding.
        $rekapKelurahanKeyed = $dataKelurahan->keyBy('id');

        // Bentuk komposisi sumber sekaligus audit konsistensi.
        $komposisiSumberTopKelurahan = $rekapSumberTopKelurahan
            ->groupBy('id_wilayah')
            ->map(function ($items) use ($rekapKelurahanKeyed) {

                $idKelurahan = (int) $items->first()->id_wilayah;

                // Jumlah berdasarkan penjumlahan seluruh kategori sumber.
                $totalMenurutSumber = (int) $items->sum('total');

                // Jumlah pembanding dari rekapitulasi wilayah.
                $totalMenurutWilayah = (int) (
                    $rekapKelurahanKeyed->get($idKelurahan)['total'] ?? 0
                );

                // Selisih ideal harus nol.
                $selisih = $totalMenurutWilayah - $totalMenurutSumber;

                return [
                    'id' => $idKelurahan,
                    'nama' => $items->first()->nama_kelurahan,

                    // Total berdasarkan komposisi sumber.
                    'total' => $totalMenurutSumber,

                    // Total pembanding berdasarkan data wilayah.
                    'totalMenurutWilayah' => $totalMenurutWilayah,

                    // Hasil audit.
                    'selisihRekonsiliasi' => $selisih,
                    'statusRekonsiliasi' => $selisih === 0
                        ? 'SESUAI'
                        : 'SELISIH',

                    'komposisi' => $items->map(fn($item) => [
                        'sumber' => $item->sumber,
                        'total' => (int) $item->total,
                        'persen' => $totalMenurutSumber > 0
                            ? round(
                                ((int) $item->total / $totalMenurutSumber) * 100,
                                1
                            )
                            : 0,
                    ])->values()->toArray(),
                ];
            })
            ->values()
            ->toArray();

        // --- DIAGNOSIS KOMPOSISI SUMBER USULAN ---
        // Ubah komposisi sumber menjadi koleksi berdasarkan nama sumber.
        $rekapSumberKeyed = collect($komposisiSumberUsulan)
        ->keyBy('sumber');

        // Ambil jumlah berdasarkan kategori sumber.
        $jumlahSumberWarga = (int) (
        $rekapSumberKeyed->get('WARGA')['total'] ?? 0
        );

        $jumlahSumberKelurahan = (int) (
        $rekapSumberKeyed->get('KELURAHAN')['total'] ?? 0
        );

        $jumlahSumberKecamatan = (int) (
        $rekapSumberKeyed->get('KECAMATAN')['total'] ?? 0
        );

        $jumlahSumberPokir = (int) (
        $rekapSumberKeyed->get('POKIR')['total'] ?? 0
        );

        $jumlahSumberSkpd = (int) (
        $rekapSumberKeyed->get('SKPD_INISIATIF')['total'] ?? 0
        );

        $jumlahSumberTidakTerklasifikasi = (int) (
        $rekapSumberKeyed->get('TIDAK TERKLASIFIKASI')['total'] ?? 0
        );

        // Sumber institusional hanya mencakup empat kategori resmi.
        // Data tidak terklasifikasi tidak dimasukkan ke kelompok ini.
        $jumlahSumberInstitusional =
        $jumlahSumberKelurahan
        + $jumlahSumberKecamatan
        + $jumlahSumberPokir
        + $jumlahSumberSkpd;

        // Persentase terhadap seluruh usulan.
        $persenSumberWarga = $totalUsulan > 0
        ? round(($jumlahSumberWarga / $totalUsulan) * 100, 1)
        : 0;

        $persenSumberInstitusional = $totalUsulan > 0
        ? round(($jumlahSumberInstitusional / $totalUsulan) * 100, 1)
        : 0;

        $persenSumberTidakTerklasifikasi = $totalUsulan > 0
        ? round(($jumlahSumberTidakTerklasifikasi / $totalUsulan) * 100, 1)
        : 0;

        // Identifikasi sumber dominan secara keseluruhan.
        $sumberDominan = collect($komposisiSumberUsulan)->first();

        $namaSumberDominan = $sumberDominan['sumber'] ?? null;
        $totalSumberDominan = (int) ($sumberDominan['total'] ?? 0);
        $persenSumberDominan = (float) ($sumberDominan['persen'] ?? 0);

        // Rekap sumber dari lima kelurahan dengan jumlah usulan terbanyak.
        $rekapAgregatSumberTop5 = $rekapSumberTopKelurahan
        ->groupBy('sumber')
        ->map(fn($items) => (int) $items->sum('total'))
        ->sortDesc();

        $sumberDominanTop5 = $rekapAgregatSumberTop5->first();

        $namaSumberDominanTop5 = $rekapAgregatSumberTop5->keys()->first();

        $totalSumberTop5 = (int) $rekapAgregatSumberTop5->sum();

        $persenSumberDominanTop5 = $totalSumberTop5 > 0
        ? round(($sumberDominanTop5 / $totalSumberTop5) * 100, 1)
        : 0;

        // --- DIAGNOSIS KELENGKAPAN DATA ASPIRASI OPERATOR ---
        // Hanya mengukur aspirasi yang berasal dari Kelurahan,
        // Kecamatan, dan Pokir. Aspirasi warga tidak dimasukkan
        // karena beberapa informasi bersifat opsional pada validasinya.

        $diagnosisRaw = (clone $baseQuery)
        ->whereIn('sumber_usulan', ['KELURAHAN', 'KECAMATAN', 'POKIR'])
        ->selectRaw("
            COUNT(*) AS total_operator,

            SUM(CASE
                WHEN NULLIF(BTRIM(COALESCE(manfaat, '')), '') IS NULL
                THEN 1 ELSE 0
            END) AS manfaat_kosong,

            SUM(CASE
                WHEN NULLIF(BTRIM(COALESCE(uraian_kelompok_sasaran, '')), '') IS NULL
                THEN 1 ELSE 0
            END) AS sasaran_kosong,

            SUM(CASE
                WHEN NULLIF(BTRIM(COALESCE(volume_teks, '')), '') IS NULL
                    AND (
                        volume_nilai IS NULL
                        OR volume_nilai <= 0
                        OR NULLIF(BTRIM(COALESCE(volume_satuan, '')), '') IS NULL
                    )
                THEN 1 ELSE 0
            END) AS volume_tidak_lengkap
        ")
        ->first();

        $totalOperator = (int) ($diagnosisRaw->total_operator ?? 0);

        $diagnosisKualitas = [
        'totalOperator' => $totalOperator,

        'manfaatKosong' => (int) ($diagnosisRaw->manfaat_kosong ?? 0),
        'sasaranKosong' => (int) ($diagnosisRaw->sasaran_kosong ?? 0),
        'volumeTidakLengkap' => (int) ($diagnosisRaw->volume_tidak_lengkap ?? 0),

        'pctManfaatKosong' => $totalOperator > 0
            ? round(($diagnosisRaw->manfaat_kosong / $totalOperator) * 100, 1)
            : 0,

        'pctSasaranKosong' => $totalOperator > 0
            ? round(($diagnosisRaw->sasaran_kosong / $totalOperator) * 100, 1)
            : 0,

        'pctVolumeTidakLengkap' => $totalOperator > 0
            ? round(($diagnosisRaw->volume_tidak_lengkap / $totalOperator) * 100, 1)
            : 0,
        ];    

        // --- 3. BANGUN NARASI ---
        $narasi = $this->buildNarasiRingkasan([
            'tahun' => $tahunAktif, 'namaPemda' => $namaPemda, 'namaAplikasi' => $namaAplikasi,
            'totalUsulan' => $totalUsulan, 'totalEstimasiWarga' => $totalEstimasiWarga, 'totalPaguDisetujui' => $totalPaguDisetujui,
            'pctWarga' => $pctWarga, 'pctOperator' => $pctOperator,
            'pctKel' => $pctCountKel,
            'pctKec' => $pctCountKec,
            'pctSkpd' => $pctCountSkpd,
            'pctDitunda' => $pctCountDitunda,
            'topIsu' => $topIsu,
            'komposisiSumberUsulan' => $komposisiSumberUsulan,
            'komposisiSumberTopKelurahan' => $komposisiSumberTopKelurahan,

            'jumlahSumberWarga' => $jumlahSumberWarga,
            'persenSumberWarga' => $persenSumberWarga,

            'jumlahSumberInstitusional' => $jumlahSumberInstitusional,
            'persenSumberInstitusional' => $persenSumberInstitusional,

            'jumlahSumberTidakTerklasifikasi' => $jumlahSumberTidakTerklasifikasi,
            'persenSumberTidakTerklasifikasi' => $persenSumberTidakTerklasifikasi,

            'namaSumberDominan' => $namaSumberDominan,
            'totalSumberDominan' => $totalSumberDominan,
            'persenSumberDominan' => $persenSumberDominan,

            'namaSumberDominanTop5' => $namaSumberDominanTop5,
            'totalSumberTop5' => $totalSumberTop5,
            'persenSumberDominanTop5' => $persenSumberDominanTop5,
            'persenTop5' => $persenTop5, 'totalUsulanKhusus' => $totalUsulanKhusus, 'pctKhusus' => $pctKhusus,
            'khusus' => [
                'lansia' => ['n' => (int) ($khususRaw->n_lansia ?? 0), 'est' => (float) ($khususRaw->est_lansia ?? 0)],
                'perempuan' => ['n' => (int) ($khususRaw->n_perempuan ?? 0), 'est' => (float) ($khususRaw->est_perempuan ?? 0)],
                'anak' => ['n' => (int) ($khususRaw->n_anak ?? 0), 'est' => (float) ($khususRaw->est_anak ?? 0)],
                'difabel' => ['n' => (int) ($khususRaw->n_difabel ?? 0), 'est' => (float) ($khususRaw->est_difabel ?? 0)],
                'miskin' => ['n' => (int) ($khususRaw->n_miskin ?? 0), 'est' => (float) ($khususRaw->est_miskin ?? 0)],
            ],
            'totalEstKhusus' => (float) ($khususRaw->total_est_khusus ?? 0),
            'totalPaguKhusus' => (float) ($khususRaw->total_pagu_khusus ?? 0),
            'totalKelurahan' => $totalKelurahan,
            'kelurahanDenganAspirasi' => $kelurahanDenganAspirasi,
            'kelurahanTanpaAspirasi' => $kelurahanTanpaAspirasi,
            'daftarKelurahanTanpaUsulan' => $daftarKelurahanTanpaUsulan,
            'usulanTerpetakanKelurahan' => $usulanTerpetakanKelurahan,
            'usulanTanpaWilayah' => $usulanTanpaWilayah,
            'usulanWilayahTidakValid' => $usulanWilayahTidakValid,
            'persenPemetaanWilayah' => $persenPemetaanWilayah,
            'persenCakupanKelurahan' => $persenCakupanKelurahan,
            'topKelurahan' => $topKelurahan,
            'topKecamatan' => $topKecamatan,
            
            'totalUsulanTop1Kelurahan' => $totalUsulanTop1Kelurahan,
            'totalUsulanTop3Kelurahan' => $totalUsulanTop3Kelurahan,
            'totalUsulanTop5Kelurahan' => $totalUsulanTop5Kelurahan,
            
            'persenTop1Kelurahan' => $persenTop1Kelurahan,
            'persenTop3Kelurahan' => $persenTop3Kelurahan,
            'persenTop5Kelurahan' => $persenTop5Kelurahan,
            'totalUsulanTop3Kelurahan' => $totalUsulanTop3Kelurahan,
            'usulanBelumTerpetakan' => $usulanBelumTerpetakan,
            'persenBelumTerpetakan' => $persenBelumTerpetakan,
        ]);

        return compact(
            'totalUsulan', 'totalEstimasiWarga', 'totalPaguDisetujui',
            'ringkasanKewenanganSubstantif',
            'rincianSelisihPembiayaan',
            'countKel', 'countKec', 'countSkpd', 'estKel', 'estKec', 'estSkpd', 
            'paguKel', 'paguKec', 'paguSkpd', 'pctCountKel', 'pctCountKec', 'pctCountSkpd',
            'pctEstKel', 'pctEstKec', 'pctEstSkpd', 'pctPaguKel', 'pctPaguKec', 'pctPaguSkpd',
            'countDitunda', 'estDitunda', 'paguDitunda',
            'pctCountDitunda', 'pctEstDitunda', 'pctPaguDitunda',
            'topIsu', 'narasi', 'namaPemda', 'namaAplikasi',
            'countBelum', 'estBelum', 'paguBelum',
            'pctCountBelum', 'pctEstBelum', 'pctPaguBelum', 'diagnosisKualitas',
            'totalKelurahan', 'kelurahanDenganAspirasi', 'kelurahanTanpaAspirasi', 'daftarKelurahanTanpaUsulan',
            'usulanTerpetakanKelurahan',
            'usulanTanpaWilayah',
            'usulanWilayahTidakValid',
            'persenPemetaanWilayah',
            'usulanBelumTerpetakan',
            'persenBelumTerpetakan',
            'selisihRekonsiliasiPemetaan', 
            'persenCakupanKelurahan', 'topKelurahan',
            'persenCakupanKelurahan', 'topKelurahan', 'topKecamatan',
            'totalUsulanTop1Kelurahan', 'totalUsulanTop3Kelurahan',
            'totalUsulanTop5Kelurahan',
            'persenTop1Kelurahan', 'persenTop3Kelurahan',
            'persenTop5Kelurahan',
            'komposisiSumberUsulan',
            'komposisiSumberTopKelurahan',
            'totalSumberTercatat',
            'selisihRekonsiliasiSumber',
            'statusRekonsiliasiSumber',
            'totalSumberTerklasifikasi',
            'persenSumberTerklasifikasi',
            'totalCountTerklasifikasi',
            'selisihRekonsiliasiJumlah',
            'statusRekonsiliasiJumlah',
            'rincianStatusBelumTerklasifikasi',
            'totalEstimasiTerklasifikasi',
            'selisihRekonsiliasiEstimasi',
            'statusRekonsiliasiEstimasi',
            'totalPaguTerklasifikasi',
            'selisihRekonsiliasiPagu',
            'statusRekonsiliasiPagu',
            'countKota', 'estKota', 'paguKota',
            'pctCountKota', 'pctEstKota', 'pctPaguKota',
        );
    }

    // =========================================================================
    // METHOD AKSI: BEKUKAN LAPORAN
    // =========================================================================
    public function bekukanLaporan(Request $request)
    {
        if (!in_array(auth()->user()->role, [\App\Enums\Role::BAPPEDA, \App\Enums\Role::ADMIN])) abort(403);

        $tenantId = auth()->user()->tenant_id;
        $tahun = (int) $request->input('tahun');
        $catatan = $request->input('catatan_versi', 'Laporan Final');
        $jenis = $request->input('jenis_laporan', 'RINGKASAN');
        $namaIsu = $request->input('nama_isu'); // Ambil nama isu dari form

        $narasi = [];
        $kpi = [];

        // Hitung data secara langsung (On-the-fly)
        if ($jenis === 'RINGKASAN') {
            $data = $this->hitungDataRingkasan($tenantId, $tahun);
            $narasi = $data['narasi'] ?? [];
            $kpi = array_diff_key($data, ['narasi' => '']);
        } 
        elseif ($jenis === 'SEMUA_ISU') {
            $totalUsulan = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahun)->count();
            $semuaIsuQuery = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahun)
                ->select('nama_item_snapshot', DB::raw('count(*) as total'))
                ->whereNotNull('nama_item_snapshot')->groupBy('nama_item_snapshot')->orderByDesc('total')->get();
            
            $kpi = [
                'data' => $semuaIsuQuery->map(fn($i) => ['nama' => $i->nama_item_snapshot, 'total' => (int) $i->total])->toArray(),
                'total_usulan' => $totalUsulan
            ];
        } 
        elseif (str_starts_with($jenis, 'ISU_') && $namaIsu) {
            // ✅ TAMBAHKAN 'usulan.' DI SINI
            $queryIsu = Usulan::where('usulan.tenant_id', $tenantId)->where('usulan.tahun_siklus', $tahun)->where('usulan.nama_item_snapshot', $namaIsu);
            $totalIsu = $queryIsu->count();
            
            $sebaranWilayahData = $queryIsu->join('wilayah', 'usulan.id_wilayah', '=', 'wilayah.id')
                ->leftJoin('wilayah as induk', 'wilayah.id_induk', '=', 'induk.id')
                ->select('wilayah.nama as nama_wilayah', 'induk.nama as nama_induk', DB::raw('count(*) as total'))
                ->groupBy('wilayah.id', 'wilayah.nama', 'induk.nama')->orderByDesc('total')->get()
                ->map(function($item) use ($totalIsu) { 
                    return [ 
                        'total' => $item->total,
                        'persen' => $totalIsu > 0 ? round(($item->total / $totalIsu) * 100, 1) : 0,
                        'wilayah' => [
                            'nama' => $item->nama_wilayah ?? '-',
                            'induk' => ['nama' => $item->nama_induk ?? '-']
                        ]
                    ]; 
                })->toArray();
            
            $kpi = [
                'total_isu' => $totalIsu,
                'sebaran_wilayah' => $sebaranWilayahData,
                'nama_isu' => $namaIsu // Simpan nama isu ke dalam JSON arsip
            ];
        } 
        elseif ($jenis === 'SEKTORAL') {
            $dataSektoral = $this->generateDataSektoral($tenantId, $tahun);
            $narasi = $dataSektoral['insight'];
            unset($dataSektoral['insight']);
            $kpi = $dataSektoral;
        }
        else {
            // Fallback untuk Insight Detail
            $cacheKey = "exec_insight_{$jenis}_{$tenantId}_{$tahun}";
            $cachedData = Cache::get($cacheKey);
            $data = $cachedData ? array_merge($cachedData['data'], ['narasi' => $cachedData['data']['insight']]) : [];
            $narasi = $data['narasi'] ?? [];
            $kpi = array_diff_key($data, ['narasi' => '', 'insight' => '']);
        }

        $lastVersi = \App\Models\LaporanRingkasan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahun)->where('jenis_laporan', $jenis)->max('versi') ?? 0;
        
        \App\Models\LaporanRingkasan::create([
            'tenant_id' => $tenantId,
            'tahun_siklus' => $tahun,
            'jenis_laporan' => $jenis,
            'versi' => $lastVersi + 1,
            'catatan_versi' => $catatan,
            'narasi_json' => $narasi,
            'kpi_json' => $kpi,
            'dibekukan_oleh' => auth()->id(),
        ]);

        return redirect()->back()->with('sukses', "Laporan berhasil dibekukan (Versi " . ($lastVersi + 1) . ").");
    }

    // =========================================================================
    // METHOD AKSI: HAPUS VERSI
    // =========================================================================
    public function hapusVersi($id)
    {
        if (!in_array(auth()->user()->role, [\App\Enums\Role::BAPPEDA, \App\Enums\Role::ADMIN])) abort(403);

        $arsip = \App\Models\LaporanRingkasan::where('tenant_id', auth()->user()->tenant_id)->findOrFail($id);
        $arsip->delete();

        // Cukup gunakan back() agar kembali ke halaman sebelumnya
        return redirect()->back()->with('sukses', "Versi laporan berhasil dihapus.");
    }

    // =========================================================================
    // METHOD AKSI: CETAK PDF
    // =========================================================================
    public function cetakPdf(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahun = (int) $request->query('tahun', tahun_siklus_aktif());
        $versi = $request->query('versi');
        $jenis = $request->query('jenis', 'RINGKASAN');

        // 1. Cari data arsip berdasarkan tenant, tahun, jenis laporan, dan versi (jika ada)
        $arsip = \App\Models\LaporanRingkasan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahun)
            ->where('jenis_laporan', $jenis)
            ->when($versi, fn($q) => $q->where('versi', $versi))
            ->orderByDesc('versi')
            ->first();

        $data = [];

        if ($arsip) {
            // Safe decode untuk kpi_json dan narasi_json
            $kpi = is_string($arsip->kpi_json)
                ? (json_decode($arsip->kpi_json, true) ?? [])
                : (array) ($arsip->kpi_json ?? []);

            $narasi = is_string($arsip->narasi_json)
                ? (json_decode($arsip->narasi_json, true) ?? [])
                : (array) ($arsip->narasi_json ?? []);

            $data = $kpi;
            $data['narasi'] = $narasi;

            // --- HANDLER SPESIFIK ARSIP PER JENIS ---
            if ($jenis === 'SEMUA_ISU') {
                $rows = null;

                // Periksa beberapa variasi key yang mungkin tersimpan pada kpi_json
                foreach (['data', 'items', 'isu', 'semua_isu'] as $key) {
                    if (!empty($kpi[$key]) && is_array($kpi[$key])) {
                        $rows = $kpi[$key];
                        break;
                    }
                }

                // Jika kpi_json langsung berupa array list numerik
                if ($rows === null && array_is_list($kpi) && !empty($kpi)) {
                    $rows = $kpi;
                }

                // Normalisasi struktur tiap baris menjadi 'nama' dan 'total'
                if (is_array($rows) && !empty($rows)) {
                    $rows = array_values(array_map(function ($item) {
                        $arr = (array) $item;
                        return [
                            'nama' => $arr['nama'] ?? $arr['nama_item_snapshot'] ?? $arr['kategori'] ?? '-',
                            'total' => (int) ($arr['total'] ?? $arr['jumlah'] ?? 0),
                        ];
                    }, $rows));
                }

                // Fallback query database jika di arsip kpi_json data isinya kosong
                if (empty($rows)) {
                    $rows = \App\Models\Usulan::where('tenant_id', $tenantId)
                        ->where('tahun_siklus', $tahun)
                        ->whereNotNull('nama_item_snapshot')
                        ->select('nama_item_snapshot', \DB::raw('count(*) as total'))
                        ->groupBy('nama_item_snapshot')
                        ->orderByDesc('total')
                        ->get()
                        ->map(fn($i) => [
                            'nama' => $i->nama_item_snapshot,
                            'total' => (int) $i->total,
                        ])
                        ->toArray();
                }

                $data['data'] = $rows;
                $data['total_usulan'] = $kpi['total_usulan'] ?? array_sum(array_column($rows, 'total'));

            } elseif (str_starts_with($jenis, 'ISU_')) {
                $data['nama_isu'] = $kpi['nama_isu'] ?? urldecode((string) $request->query('nama_isu', 'Isu'));
                $data['total_isu'] = $kpi['total_isu'] ?? 0;
                $data['sebaran_wilayah'] = $kpi['sebaran_wilayah'] ?? [];

            } elseif ($jenis === 'SEKTORAL') {
                $fallbackSektoral = $this->generateDataSektoral($tenantId, $tahun);

                $data['insight'] = array_merge([
                    'analisis_korelasi' => '',
                    'ketimpangan_wilayah' => '',
                    'anomali' => [],
                    'rekomendasi' => [],
                ], !empty($narasi) ? $narasi : (array) ($fallbackSektoral['insight'] ?? []));

                $data['usulanPerKategori'] = $kpi['usulanPerKategori'] ?? ($fallbackSektoral['usulanPerKategori'] ?? []);
                $data['sektoralData'] = $kpi['sektoralData'] ?? ($fallbackSektoral['sektoralData'] ?? []);
                $data['mappings'] = $kpi['mappings'] ?? ($fallbackSektoral['mappings'] ?? []);
            }

            $data['isArsip'] = true;
            $data['arsip'] = $arsip;

        } else {
            // --- MODE LIVE (NON-ARSIP) ---
            if ($jenis === 'RINGKASAN') {
                $data = $this->hitungDataRingkasan($tenantId, $tahun);

            } elseif ($jenis === 'SEMUA_ISU') {
                $cached = \Cache::get("exec_{$jenis}_{$tenantId}_{$tahun}");
                $rows = is_array($cached['data'] ?? null) ? $cached['data'] : null;

                if (!is_array($rows) || empty($rows)) {
                    $rows = \App\Models\Usulan::where('tenant_id', $tenantId)
                        ->where('tahun_siklus', $tahun)
                        ->whereNotNull('nama_item_snapshot')
                        ->select('nama_item_snapshot', \DB::raw('count(*) as total'))
                        ->groupBy('nama_item_snapshot')
                        ->orderByDesc('total')
                        ->get()
                        ->map(fn($i) => [
                            'nama' => $i->nama_item_snapshot,
                            'total' => (int) $i->total,
                        ])
                        ->toArray();
                }

                $data = is_array($cached) ? $cached : [];
                $data['data'] = $rows;
                $data['total_usulan'] = $data['total_usulan'] ?? \App\Models\Usulan::where('tenant_id', $tenantId)
                    ->where('tahun_siklus', $tahun)
                    ->count();

            } elseif (str_starts_with($jenis, 'ISU_')) {
                $cached = \Cache::get("exec_{$jenis}_{$tenantId}_{$tahun}");
                $namaIsu = urldecode((string) $request->query('nama_isu', $cached['nama_isu'] ?? 'Isu'));

                $data = is_array($cached) ? $cached : [];

                if (empty($data['sebaran_wilayah']) && $namaIsu !== 'Isu') {
                    $baseIsuQuery = \App\Models\Usulan::query()
                        ->where('usulan.tenant_id', $tenantId)
                        ->where('usulan.tahun_siklus', $tahun)
                        ->where('usulan.nama_item_snapshot', $namaIsu);

                    $totalIsu = (clone $baseIsuQuery)->count();
                    $sebaranWilayahData = (clone $baseIsuQuery)
                        ->leftJoin('wilayah', 'usulan.id_wilayah', '=', 'wilayah.id')
                        ->leftJoin('wilayah as induk', 'wilayah.id_induk', '=', 'induk.id')
                        ->select(
                            'wilayah.nama as nama_wilayah',
                            'induk.nama as nama_induk',
                            \DB::raw('count(*) as total')
                        )
                        ->groupBy('wilayah.id', 'wilayah.nama', 'induk.nama')
                        ->orderByDesc('total')
                        ->get()
                        ->map(function ($item) use ($totalIsu) {
                            return [
                                'total' => (int) $item->total,
                                'persen' => $totalIsu > 0 ? round(($item->total / $totalIsu) * 100, 1) : 0,
                                'wilayah' => [
                                    'nama' => $item->nama_wilayah ?? '-',
                                    'induk' => ['nama' => $item->nama_induk ?? '-'],
                                ],
                            ];
                        })
                        ->toArray();

                    $data['total_isu'] = $totalIsu;
                    $data['sebaran_wilayah'] = $sebaranWilayahData;
                } else {
                    $data['total_isu'] = $data['total_isu'] ?? 0;
                    $data['sebaran_wilayah'] = $data['sebaran_wilayah'] ?? [];
                }

                $data['nama_isu'] = $namaIsu;

            } elseif ($jenis === 'SEKTORAL') {
                $dataSektoral = $this->generateDataSektoral($tenantId, $tahun);
                $data = array_merge($dataSektoral, [
                    'insight' => array_merge([
                        'analisis_korelasi' => '',
                        'ketimpangan_wilayah' => '',
                        'anomali' => [],
                        'rekomendasi' => [],
                    ], (array) ($dataSektoral['insight'] ?? [])),
                    'usulanPerKategori' => $dataSektoral['usulanPerKategori'] ?? [],
                    'sektoralData' => $dataSektoral['sektoralData'] ?? [],
                    'mappings' => $dataSektoral['mappings'] ?? [],
                ]);

            } else {
                $cacheKey = "exec_insight_{$jenis}_{$tenantId}_{$tahun}";
                $cachedData = \Cache::get($cacheKey);
                $detailData = is_array($cachedData['data'] ?? null) ? $cachedData['data'] : [];
                $data = array_merge($detailData, [
                    'narasi' => $detailData['insight'] ?? [],
                ]);
            }

            $data['isArsip'] = false;
            $data['arsip'] = null;
        }

        // Informasi metadata umum
        $data['tahunAktif'] = $tahun;
        $data['namaPemda'] = tenant_aktif()?->nama_pemda ?? 'Pemerintah Daerah';
        $data['namaAplikasi'] = \App\Models\PengaturanUmum::getData($tenantId)->nama_aplikasi ?? 'AYO';

        // 2. Tentukan nama template view PDF
        if ($jenis === 'RINGKASAN') {
            $viewName = 'operator.eksekutif.ringkasan-pdf';
        } elseif ($jenis === 'SEMUA_ISU') {
            $viewName = 'operator.eksekutif.semua-isu-pdf';
        } elseif (str_starts_with($jenis, 'ISU_')) {
            $viewName = 'operator.eksekutif.detail-isu-pdf';
        } elseif ($jenis === 'SEKTORAL') {
            $viewName = 'operator.eksekutif.insight-sektoral-pdf';
        } else {
            $viewName = 'operator.eksekutif.insight-detail-pdf';
        }

        // 3. Render dan Stream PDF
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView($viewName, $data)->setPaper('a4', 'portrait');
        return $pdf->stream("Laporan-{$jenis}-{$tahun}.pdf");
    }

    // =========================================================================
    // METHOD HELPER: BANGUN NARASI
    // =========================================================================
    private function buildNarasiRingkasan(array $d): array
    {
        $rp = fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
        $num = fn($n) => number_format((float) $n, 0, ',', '.');

        $lblKelurahanLow = label_kelurahan_lower();
        $lblWilayahLow = label_wilayah_lower();
        $labelSumber = fn($sumber) => match ($sumber) {
            'KELURAHAN' => label_kelurahan(),
            'KECAMATAN' => label_wilayah(),
            'SKPD_INISIATIF' => 'Inisiatif SKPD',
            'TIDAK TERKLASIFIKASI' => 'Tidak Terklasifikasi',
            default => str_replace('_', ' ', (string) $sumber),
        };
        $app = $d['namaAplikasi'];

        if ($d['totalUsulan'] === 0) {
            return [
                'p1' => "Pada Tahun Anggaran {$d['tahun']}, belum ada usulan yang tercatat masuk ke dalam sistem {$app}.",
                'p2' => "Karena belum ada usulan, analisis isu dominan belum dapat dilakukan.",
                'p3' => "Belum ada data untuk menganalisis sasaran khusus atau kelompok rentan pada tahun ini.",
                'p4' => "Data partisipasi wilayah juga belum tersedia untuk dirangkum.",
            ];
        }

        // P1 - KOMPOSISI DAN ANALISIS SUMBER USULAN
        $p1 = "Pada Tahun Anggaran {$d['tahun']}, {$app} mencatat {$num($d['totalUsulan'])} usulan yang masuk dari seluruh wilayah. ";

        $jumlahWargaP1 = (int) ($d['jumlahSumberWarga'] ?? 0);
        $persenWargaP1 = (float) ($d['persenSumberWarga'] ?? 0);

        $jumlahInstitusionalP1 = (int) ($d['jumlahSumberInstitusional'] ?? 0);
        $persenInstitusionalP1 = (float) ($d['persenSumberInstitusional'] ?? 0);

        $jumlahTidakTerklasifikasiP1 = (int) ($d['jumlahSumberTidakTerklasifikasi'] ?? 0);
        $persenTidakTerklasifikasiP1 = (float) ($d['persenSumberTidakTerklasifikasi'] ?? 0);

        $p1 .= "Komposisi sumber terdiri atas {$num($jumlahWargaP1)} usulan warga langsung ({$persenWargaP1}%), "
            . "{$num($jumlahInstitusionalP1)} usulan dari kanal kelembagaan resmi "
            . "({$persenInstitusionalP1}%), yang meliputi ". label_kelurahan() . ", " . label_wilayah() . ", Pokir, "
            . "dan inisiatif SKPD. ";

        if ($jumlahTidakTerklasifikasiP1 > 0) {
            $p1 .= "Terdapat {$num($jumlahTidakTerklasifikasiP1)} usulan "
                . "({$persenTidakTerklasifikasiP1}%) dengan sumber tidak terklasifikasi. "
                . "Data tersebut perlu diperiksa karena mengurangi kepastian "
                . "mengenai asal kanal pengusulan. ";
        }

        $namaSumberDominanP1 = !empty($d['namaSumberDominan'])
            ? $labelSumber($d['namaSumberDominan'])
            : null;
        $totalSumberDominanP1 = (int) ($d['totalSumberDominan'] ?? 0);
        $persenSumberDominanP1 = (float) ($d['persenSumberDominan'] ?? 0);

        if ($namaSumberDominanP1 && $totalSumberDominanP1 > 0) {
            $p1 .= "Sumber terbesar adalah {$namaSumberDominanP1}, "
                . "dengan {$num($totalSumberDominanP1)} usulan "
                . "({$persenSumberDominanP1}% dari seluruh usulan). ";
        }

        $namaSumberDominanTop5P1 = !empty($d['namaSumberDominanTop5'])
            ? $labelSumber($d['namaSumberDominanTop5'])
            : null;
        $totalSumberTop5P1 = (int) ($d['totalSumberTop5'] ?? 0);
        $persenSumberDominanTop5P1 = (float) ($d['persenSumberDominanTop5'] ?? 0);

        $jumlahKelurahanTopP1 = count(
            $d['komposisiSumberTopKelurahan'] ?? []
        );
        
        if (
            $namaSumberDominanTop5P1
            && $totalSumberTop5P1 > 0
            && $jumlahKelurahanTopP1 > 0
        ) {
            $p1 .= "Pada {$num($jumlahKelurahanTopP1)} {$lblKelurahanLow} "
                . "dengan jumlah usulan terbanyak, sumber yang paling "
                . "dominan adalah {$namaSumberDominanTop5P1}, "
                . "mencakup {$persenSumberDominanTop5P1}% dari usulan "
                . "yang tercatat pada masing-masing wilayah tersebut. ";
        }

        $p1 .= "Estimasi Anggaran tercatat sebesar {$rp($d['totalEstimasiWarga'])}, "
            . "sedangkan Alokasi Anggaran yang dicatat operator dalam proses Musrenbang "
            . "mencapai {$rp($d['totalPaguDisetujui'])}. Nilai tersebut "
            . "belum dapat dimaknai sebagai alokasi APBD/DPA atau realisasi anggaran. ";

        $p1 .= "Berdasarkan kelompok status proses, {$d['pctKel']}% usulan berada di lingkup "
            . "{$lblKelurahanLow}, {$d['pctKec']}% di {$lblWilayahLow}, "
            . "{$d['pctSkpd']}% berada dalam kelompok SKPD, "
            . "dan {$d['pctDitunda']}% ditunda ke siklus berikutnya.";

        // P2
        $isuCount = count($d['topIsu']);
        if ($isuCount === 0) {
            $p2 = "Belum ada data isu yang dapat dirangkum pada tahun ini.";
        } else {
            $kata = [1 => 'Satu', 2 => 'Dua', 3 => 'Tiga', 4 => 'Empat', 5 => 'Lima'];
            $label = $kata[$isuCount] ?? $isuCount;
            $isuLabels = [];
            foreach ($d['topIsu'] as $idx => $i) {
                $isuLabels[] = $idx === 0 ? "{$i['nama_item_snapshot']} sebanyak {$num($i['total'])} usulan" : "{$i['nama_item_snapshot']} ({$num($i['total'])})";
            }
            if (count($isuLabels) === 1) $daftarIsu = $isuLabels[0];
            elseif (count($isuLabels) === 2) $daftarIsu = $isuLabels[0] . ' dan ' . $isuLabels[1];
            else { $last = array_pop($isuLabels); $daftarIsu = implode(', ', $isuLabels) . ', dan ' . $last; }
            $p2 = "{$label} isu dengan usulan terbanyak adalah {$daftarIsu}. Secara kolektif, isu-isu ini mencakup {$d['persenTop5']}% dari seluruh usulan yang diterima pada tahun ini.";
        }

        // P3
        if ($d['totalUsulanKhusus'] === 0) {
            $p3 = "Pada tahun ini belum tercatat usulan yang secara eksplisit menyasar kelompok rentan (lansia, perempuan, anak, difabel, atau masyarakat miskin).";
        } else {
            $k = $d['khusus'];
            $p3 = "Dari seluruh usulan, {$num($d['totalUsulanKhusus'])} usulan ({$d['pctKhusus']}%) secara eksplisit menyasar minimal satu kelompok rentan. ";
            $p3 .= "Rinciannya: Lansia {$num($k['lansia']['n'])} usulan dengan estimasi {$rp($k['lansia']['est'])}, ";
            $p3 .= "Perempuan {$num($k['perempuan']['n'])} usulan ({$rp($k['perempuan']['est'])}), ";
            $p3 .= "Anak {$num($k['anak']['n'])} usulan ({$rp($k['anak']['est'])}), ";
            $p3 .= "Difabel {$num($k['difabel']['n'])} usulan ({$rp($k['difabel']['est'])}), ";
            $p3 .= "dan Masyarakat Miskin {$num($k['miskin']['n'])} usulan ({$rp($k['miskin']['est'])}). ";
            $p3 .= "Secara agregat, usulan yang menyasar kelompok rentan memiliki Estimasi Anggaran sebesar {$rp($d['totalEstKhusus'])}, dengan Alokasi Anggaran yang dicatat operator sebesar {$rp($d['totalPaguKhusus'])}. Nilai tersebut bukan bukti alokasi APBD/DPA maupun realisasi anggaran. ";
            $p3 .= "Perlu dicatat bahwa satu usulan dapat menyasar lebih dari satu kelompok, sehingga jumlah rincian tidak sama dengan total usulan kelompok rentan.";
        }

        // P4 - CAKUPAN DAN SEBARAN ASPIRASI PER KELURAHAN
        $totalKelurahanP4 = (int) ($d['totalKelurahan'] ?? 0);
        $kelurahanAdaP4 = (int) ($d['kelurahanDenganAspirasi'] ?? 0);
        $kelurahanTanpaP4 = (int) ($d['kelurahanTanpaAspirasi'] ?? 0);

        $persenTanpaAspirasiP4 = $totalKelurahanP4 > 0
            ? round(($kelurahanTanpaP4 / $totalKelurahanP4) * 100, 1)
            : 0;

        $totalBelumTerpetakanP4 = (int) ($d['usulanBelumTerpetakan'] ?? 0);
        $persenBelumTerpetakanP4 = (float) ($d['persenBelumTerpetakan'] ?? 0);

        $totalTop3P4 = (int) ($d['totalUsulanTop3Kelurahan'] ?? 0);
        $persenTop3P4 = (float) ($d['persenTop3Kelurahan'] ?? 0);

        $p4 = "Cakupan usulan pembangunan baru menjangkau "
            . "{$num($kelurahanAdaP4)} dari {$num($totalKelurahanP4)} "
            . "{$lblKelurahanLow} aktif ({$d['persenCakupanKelurahan']}%). ";

        $p4 .= "{$num($kelurahanTanpaP4)} {$lblKelurahanLow} "
            . "({$persenTanpaAspirasiP4}%) belum memiliki usulan "
            . "yang tercatat pada tahun berjalan. ";

        if ($totalTop3P4 > 0) {
            $p4 .= "Tiga {$lblKelurahanLow} dengan jumlah usulan terbanyak "
                . "mencatat {$num($totalTop3P4)} usulan, "
                . "setara {$persenTop3P4}% dari seluruh usulan. ";
        }

        if (count($d['topKelurahan']) > 0) {
            $kelurahanLabels = [];

            foreach ($d['topKelurahan'] as $idx => $k) {
                $kelurahanLabels[] = $idx === 0
                    ? "{$k['nama']} dengan {$num($k['total'])} usulan"
                    : "{$k['nama']} ({$num($k['total'])})";
            }

            if (count($kelurahanLabels) === 1) {
                $daftarKelurahan = $kelurahanLabels[0];
            } elseif (count($kelurahanLabels) === 2) {
                $daftarKelurahan = $kelurahanLabels[0] . ' dan ' . $kelurahanLabels[1];
            } else {
                $last = array_pop($kelurahanLabels);
                $daftarKelurahan = implode(', ', $kelurahanLabels) . ', dan ' . $last;
            }

            $p4 .= "Jumlah usulan terbanyak tercatat di "
                . "{$daftarKelurahan}. ";
        }

        if (count($d['topKecamatan']) > 0) {
            $kecLabels = [];

            foreach ($d['topKecamatan'] as $idx => $k) {
                $kecLabels[] = $idx === 0
                    ? "{$k['nama']} dengan {$num($k['total'])} usulan"
                    : "{$k['nama']} ({$num($k['total'])})";
            }

            if (count($kecLabels) === 1) {
                $daftarKec = $kecLabels[0];
            } elseif (count($kecLabels) === 2) {
                $daftarKec = $kecLabels[0] . ' dan ' . $kecLabels[1];
            } else {
                $last = array_pop($kecLabels);
                $daftarKec = implode(', ', $kecLabels) . ', dan ' . $last;
            }

            $p4 .= "Pada tingkat {$lblWilayahLow}, jumlah usulan terbanyak "
                . "tercatat di {$daftarKec}. ";
        }

        if ($totalBelumTerpetakanP4 > 0) {
            $p4 .= "{$num($totalBelumTerpetakanP4)} usulan "
                . "({$persenBelumTerpetakanP4}%) belum berhasil dipetakan "
                . "ke {$lblKelurahanLow} aktif karena tidak memiliki referensi wilayah "
                . "atau memiliki referensi wilayah yang tidak valid. ";
        }

        if ($kelurahanTanpaP4 > 0 || $totalBelumTerpetakanP4 > 0) {
            $p4 .= "Kombinasi {$lblKelurahanLow} tanpa usulan tercatat, konsentrasi "
                . "usulan pada wilayah tertentu, dan data lokasi yang belum "
                . "terpetakan perlu menjadi perhatian dalam evaluasi jangkauan "
                . "penjaringan aspirasi. Kondisi ini merupakan indikasi "
                . "ketidakmerataan pencatatan wilayah, bukan bukti bahwa "
                . "wilayah tersebut tidak memiliki kebutuhan pembangunan. "
                . "Angka ini juga belum mengukur tingkat partisipasi penduduk "
                . "karena belum memperhitungkan jumlah penduduk maupun "
                . "rumah tangga di setiap {$lblKelurahanLow}.";
        }

        return ['p1' => $p1, 'p2' => $p2, 'p3' => $p3, 'p4' => rtrim($p4)];
    }

    public function tampilkanInsight(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();
        
        $jenis = $request->query('jenis', 'DETAIL'); // Default DETAIL
        $tahunPilih = (int) $request->query('tahun', $tahunAktif);
        $versiPilih = $request->query('versi'); 

        // 1. Cek Ketersediaan Arsip
        $queryArsip = \App\Models\LaporanRingkasan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunPilih)->where('jenis_laporan', $jenis);
            
        if ($versiPilih) {
            $arsip = (clone $queryArsip)->where('versi', $versiPilih)->first();
        } else {
            $arsip = (clone $queryArsip)->orderByDesc('versi')->first();
        }
        
        $listVersi = (clone $queryArsip)->orderByDesc('versi')->get(['versi', 'catatan_versi', 'created_at']);
        $tahunTersedia = \App\Models\Usulan::where('tenant_id', $tenantId)->distinct()->orderByDesc('tahun_siklus')->pluck('tahun_siklus');
        if (!$tahunTersedia->contains($tahunAktif)) { $tahunTersedia->push($tahunAktif); }

        $isArsip = $arsip !== null;
        $namaPemda = tenant_aktif()?->nama_pemda ?? 'Pemerintah Daerah';
        $namaAplikasi = \App\Models\PengaturanUmum::getData($tenantId)->nama_aplikasi ?? 'AYO';

        // 2. Jika Arsip Ada, Tampilkan dari JSON
        if ($isArsip) {
            $data = $arsip->kpi_json;
            $data['insight'] = $arsip->narasi_json;
            // Pastikan data array tetap terbaca di view
            $data['topKampung'] = $data['topKampung'] ?? [];
            $data['gapData'] = $data['gapData'] ?? [];
            $data['klasterData'] = $data['klasterData'] ?? [];
            $data['totalUsulan'] = $data['totalUsulan'] ?? 0;
            $data['countWarga'] = $data['countWarga'] ?? 0;
            $data['countOperator'] = $data['countOperator'] ?? 0;
            
            return view('operator.eksekutif.insight-detail', array_merge($data, [
                'tahunAktif' => $tahunPilih, 'tahunPilih' => $tahunPilih, 'tahunTersedia' => $tahunTersedia,
                'jenisLaporan' => $jenis, 'isArsip' => true, 'arsip' => $arsip, 'listVersi' => $listVersi,
                'namaPemda' => $namaPemda, 'namaAplikasi' => $namaAplikasi,
            ]));
        }

        // 3. Jika Live, Generate AI
        $cacheKey = "exec_insight_{$jenis}_{$tenantId}_{$tahunPilih}";
        $cachedData = Cache::get($cacheKey);
        $fingerprint = md5(Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunPilih)->max('updated_at') . '|' . $tahunPilih);

        if ($cachedData && $cachedData['fingerprint'] === $fingerprint) {
            return view('operator.eksekutif.insight-detail', array_merge($cachedData['data'], [
                'tahunAktif' => $tahunPilih, 'tahunPilih' => $tahunPilih, 'tahunTersedia' => $tahunTersedia,
                'jenisLaporan' => $jenis, 'isArsip' => false, 'arsip' => null, 'listVersi' => collect(),
                'namaPemda' => $namaPemda, 'namaAplikasi' => $namaAplikasi,
            ]));
        }

        $totalUsulan = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunPilih)->count();
        $countWarga = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunPilih)
            ->where(function($q) { $q->where('sumber_usulan', \App\Enums\SumberUsulan::WARGA->value)->orWhereNull('sumber_usulan'); })->count();
        $countOperator = $totalUsulan - $countWarga;

        $topKampungQuery = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunPilih)
            ->select('id_kampung', DB::raw('count(*) as total'))
            ->whereNotNull('id_kampung')->groupBy('id_kampung')->orderByDesc('total')->take(3)
            ->with('kampung:id,nama')->get();
        $topKampung = $topKampungQuery->map(fn($k) => ['nama' => $k->kampung?->nama ?? 'N/A', 'total' => (int) $k->total])->toArray();

        $gapData = VisiMisi::where('tenant_id', $tenantId)
            ->where('level', 'SASARAN')->where('tahun_mulai', '<=', $tahunPilih)->where('tahun_akhir', '>=', $tahunPilih)
            ->withCount(['aiUsulans' => function($q) use ($tenantId, $tahunPilih) {
                $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunPilih);
            }])->orderByDesc('ai_usulans_count')->take(5)->get()
            ->map(fn($s) => ['nama' => $s->nama, 'total' => $s->ai_usulans_count])->toArray();

        $samples = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunPilih)
            ->whereNotNull('permasalahan')->where('permasalahan', '!=', '')
            ->inRandomOrder()->take(25)->pluck('permasalahan');
        $maskedSamples = $samples->map(fn($text) => $this->maskPii($text))->toArray();

        $insight = null;
        $klasterData = [];

        try {
            $prompt = "Anda adalah Analis Perencanaan Pembangunan Daerah. Tugas Anda melakukan analisis mendalam berdasarkan data Musrenbang Tahun {$tahunPilih}.\n\n";
            $prompt .= "DATA 1 (Gap RPJMD): " . json_encode($gapData) . "\n";
            $prompt .= "DATA 2 (Top Kampung): " . json_encode($topKampung) . "\n";
            $prompt .= "DATA 3 (Sampel Teks Warga):\n- " . implode("\n- ", $maskedSamples) . "\n\n";
            $prompt .= "TUGAS ANDA:\n";
            $prompt .= "1. Dari DATA 3, lakukan 'Semantic Clustering'. Kelompokkan menjadi maksimal 4 klaster masalah utama. Kembalikan dalam format JSON Array: [{\"nama\": \"Klaster Jalan\", \"jumlah\": 10, \"deskripsi\": \"...\"}].\n";
            $prompt .= "2. Tulis narasi 'summary' (2 paragraf) yang menyoroti pola dari klaster tersebut.\n";
            $prompt .= "3. Tulis narasi 'gap_narasi' (1 paragraf) menganalisis ketimpangan antara usulan warga dengan Sasaran RPJMD (DATA 1).\n";
            $prompt .= "4. Tulis narasi 'anomali_narasi' (1 paragraf) menganalisis kampung yang jumlah usulannya tidak wajar (DATA 2).\n";
            $prompt .= "5. Berikan 3 poin 'rekomendasi' strategis.\n\n";
            $prompt .= "KEMBALIKAN HANYA FORMAT JSON MURNI TANPA MARKDOWN DENGAN STRUKTUR:\n";
            $prompt .= "{\n  \"klaster\": [{\"nama\": \"...\", \"jumlah\": 10, \"deskripsi\": \"...\"}],\n  \"summary\": \"...\",\n  \"gap_narasi\": \"...\",\n  \"anomali_narasi\": \"...\",\n  \"rekomendasi\": [\"...\", \"...\", \"...\"]\n}";

            $res = $this->generateInsightBerat($prompt);
            $resClean = preg_replace('/```json/i', '', $res);
            $resClean = preg_replace('/```/', '', $resClean);
            $data = json_decode(trim($resClean), true);

            if (is_array($data) && isset($data['summary'])) {
                $insight = $data;
                $klasterData = $data['klaster'] ?? [];
            } else {
                throw new \Exception('Format JSON AI tidak valid.');
            }
        } catch (\Throwable $e) {
            \Log::error('Gagal generate insight detail: ' . $e->getMessage());
            $insight = [
                'summary' => "Berdasarkan data Musrenbang {$tahunPilih}, terkumpul {$totalUsulan} usulan. Analisis mendalam sedang diproses.",
                'gap_narasi' => "Data ketimpangan RPJMD belum dapat dianalisis saat ini.",
                'anomali_narasi' => "Data anomali kampung belum dapat dianalisis saat ini.",
                'rekomendasi' => ["Lakukan pembinaan operator.", "Sinkronisasi dengan OPD.", "Alokasikan anggaran proporsional."]
            ];
            $klasterData = [['nama' => 'Data Belum Tersedia', 'jumlah' => 1, 'deskripsi' => '-']];
        }

        $viewData = [
            'insight' => $insight, 'totalUsulan' => $totalUsulan, 'countWarga' => $countWarga,
            'countOperator' => $countOperator, 'topKampung' => $topKampung, 'gapData' => $gapData,
            'klasterData' => $klasterData
        ];

        Cache::put($cacheKey, ['fingerprint' => $fingerprint, 'data' => $viewData], now()->addDays(30));

        return view('operator.eksekutif.insight-detail', array_merge($viewData, [
            'tahunAktif' => $tahunPilih, 'tahunPilih' => $tahunPilih, 'tahunTersedia' => $tahunTersedia,
            'jenisLaporan' => $jenis, 'isArsip' => false, 'arsip' => null, 'listVersi' => collect(),
            'namaPemda' => $namaPemda, 'namaAplikasi' => $namaAplikasi,
        ]));
    }

    // Helper Masking PII
    private function maskPii($text)
    {
        // Sembunyikan No HP (08xx, +628xx)
        $text = preg_replace('/(\+62|62|0)8[0-9]{7,11}/', '[HP]', $text);
        // Sembunyikan NIK (16 digit angka)
        $text = preg_replace('/\b\d{16}\b/', '[NIK]', $text);
        // Sembunyikan Email
        $text = preg_replace('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', '[EMAIL]', $text);
        // Sembunyikan Nama dengan gelar (Pak/Bu/Sdr/Bapak/Ibu)
        $text = preg_replace('/\b(Bapak|Ibu|Pak|Bu|Sdr|Saudara|Mas|Mbak)\s+[A-Z][a-z]+/i', '$1 [NAMA]', $text);
        
        return $text;
    }

    // Helper AI dengan Limit Token Lebih Besar (Untuk Insight Detail)
    private function generateInsightBerat(string $prompt): string
    {
        try {
            $aiService = app(\App\Services\AiMatchingService::class);
            return $aiService->generateDeepAnalysis($prompt);
        } catch (\Throwable $e) {
            \Log::warning('generateInsightBerat error: ' . $e->getMessage());
            return '';
        }
    }

    public function peta()
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();
        $tahunTersedia = Usulan::where('tenant_id', $tenantId)->distinct()->orderByDesc('tahun_siklus')->pluck('tahun_siklus');
        if (!$tahunTersedia->contains($tahunAktif)) { $tahunTersedia->push($tahunAktif); }
        
        $kecamatans = \App\Models\Wilayah::where('tenant_id', $tenantId)->where('level', 'KECAMATAN')->orderBy('nama')->get();
        $kelurahans = \App\Models\Wilayah::where('tenant_id', $tenantId)->where('level', 'KELURAHAN')->orderBy('nama')->get();
        
        // ✅ TAMBAHAN BARU: Ambil data Kampung
        $kampungs = \App\Models\Wilayah::where('tenant_id', $tenantId)->where('level', 'KAMPUNG')->orderBy('nama')->get();
        
        $kategoris = \App\Models\KategoriItem::where('tenant_id', $tenantId)
            ->where('aktif', true)
            ->orderBy('nama_kategori')
            ->get(['id', 'nama_kategori', 'tahun_kamus']); // ✅ Tambahkan tahun_kamus

        $kodeTenant = strtolower(app()->bound('tenant') ? app('tenant')->kode_tenant : 'yog');
        $urlGeoKampung = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kampung.geojson']);
        $urlGeoKelurahan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kelurahan.geojson']);
        $urlGeoKecamatan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kecamatan.geojson']);

        // ✅ Tambahkan 'kampungs' ke dalam compact
        return view('operator.eksekutif.peta', compact('tahunAktif', 'tahunTersedia', 'kecamatans', 'kelurahans', 'kampungs', 'kategoris', 'urlGeoKelurahan', 'urlGeoKecamatan', 'urlGeoKampung'));
    }

    public function getWilayahProfile(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();
        
        $namaWilayahRaw = $request->query('nama');
        $level = strtoupper($request->query('level')); 

        if (!$namaWilayahRaw || !in_array($level, ['KECAMATAN', 'KELURAHAN', 'KAMPUNG'])) {
            return response()->json(['error' => 'Parameter tidak valid'], 400);
        }

        // Bersihkan awalan nama
        $namaWilayahClean = preg_replace('/^(KEC\.|KECAMATAN|KEL\.|KELURAHAN|KAMPUNG|KEMANTREN|KAPANEWON)\s+/i', '', $namaWilayahRaw);
        $namaWilayahClean = trim($namaWilayahClean);

        $wilayah = \App\Models\Wilayah::where('tenant_id', $tenantId)
            ->where('level', $level)
            ->where('nama', 'ilike', $namaWilayahClean)
            ->first();

        if (!$wilayah) {
            return response()->json(['error' => 'Wilayah tidak ditemukan di database.'], 404);
        }

        $queryBase = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif);

        if ($level === 'KECAMATAN') {
            $kelurahanIds = \App\Models\Wilayah::where('id_induk', $wilayah->id)->pluck('id')->toArray();
            $queryBase->where(function($q) use ($wilayah, $kelurahanIds) {
                $q->where('id_wilayah', $wilayah->id)->orWhereIn('id_wilayah', $kelurahanIds);
            });
        } elseif ($level === 'KELURAHAN') {
            $queryBase->where('id_wilayah', $wilayah->id);
        } elseif ($level === 'KAMPUNG') {
            $queryBase->where('id_kampung', $wilayah->id);
        }

        // 1. Total Usulan
        $totalUsulan = (clone $queryBase)->count();

        // 2. Total Estimasi Warga
        $rumusEstimasi = "(CASE
            WHEN sumber_usulan = 'WARGA'
                AND COALESCE(estimasi_harga_warga, 0) > 0
                THEN estimasi_harga_warga
            WHEN sumber_usulan IN ('KELURAHAN', 'KECAMATAN')
                AND COALESCE(estimasi_harga_operator, 0) > 0
                THEN estimasi_harga_operator
            ELSE (
                COALESCE(volume_nilai,0) *
                ((COALESCE(harga_satuan_min_snapshot,0) +
                COALESCE(harga_satuan_max_snapshot,0)) / 2)
            )
        END)";
        $totalEstimasi = (clone $queryBase)->sum(DB::raw($rumusEstimasi));

        // 3. Pagu Disetujui (Hanya Kewenangan Wilayah)
        $queryPagu = (clone $queryBase)->whereIn('status', [
            \App\Enums\StatusUsulan::KEWENANGAN_KELURAHAN->value,
            \App\Enums\StatusUsulan::KEWENANGAN_KECAMATAN->value,
        ]);
        $totalPaguWilayah = $queryPagu->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)'));

        // 4. Breakdown (Rincian Alokasi)
        $statusGroups = [
            'kelurahan' => [\App\Enums\StatusUsulan::KEWENANGAN_KELURAHAN->value],
            'kecamatan' => [\App\Enums\StatusUsulan::KEWENANGAN_KECAMATAN->value],
            'skpd' => [\App\Enums\StatusUsulan::DITERUSKAN_KE_SKPD->value, \App\Enums\StatusUsulan::DITINDAKLANJUTI->value, \App\Enums\StatusUsulan::DITANGGAPI_BELUM_TINDAK->value],
            'rekap' => [\App\Enums\StatusUsulan::MASUK_REKAP_KOTA->value, \App\Enums\StatusUsulan::SELESAI->value],
            'belum' => [\App\Enums\StatusUsulan::USULAN_BARU->value, \App\Enums\StatusUsulan::DIVERIFIKASI->value, \App\Enums\StatusUsulan::DITERUSKAN_KE_KECAMATAN->value, \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_KELURAHAN->value, \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value],
            'ditolak' => [\App\Enums\StatusUsulan::DITOLAK_KELURAHAN->value, \App\Enums\StatusUsulan::DITOLAK_KECAMATAN->value, \App\Enums\StatusUsulan::DITOLAK_SKPD->value]
        ];

        $breakdown = [];
        foreach ($statusGroups as $key => $statuses) {
            $q = (clone $queryBase)->whereIn('status', $statuses);
            // Jika pagu kosong, gunakan estimasi (khusus SKPD & Rekap)
            $nilai = $q->sum(DB::raw("CASE 
                WHEN (COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)) > 0 
                THEN (COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0))
                ELSE {$rumusEstimasi} END"));
            $breakdown[$key] = $nilai;
        }

        // 5. Top Kategori
        $topKategori = (clone $queryBase)
            ->select('id_kategori_item', DB::raw('count(*) as total'))
            ->whereNotNull('id_kategori_item')
            ->groupBy('id_kategori_item')
            ->orderByDesc('total')
            ->take(3)
            ->with('kategoriItem:id,nama_kategori')
            ->get()
            ->map(fn($item) => [
                'nama' => $item->kategoriItem ? $item->kategoriItem->nama_kategori : 'Umum',
                'total' => $item->total
            ]);

        return response()->json([
            'nama_wilayah' => $wilayah->nama,
            'level' => $level,
            'total_usulan' => $totalUsulan,
            'total_estimasi' => $totalEstimasi,
            'total_pagu_wilayah' => $totalPaguWilayah,
            'breakdown' => $breakdown,
            'top_kategori' => $topKategori
        ]);
    }

    public function sla()
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();
        $statusAkhir = [\App\Enums\StatusUsulan::SELESAI->value, \App\Enums\StatusUsulan::MASUK_REKAP_KOTA->value, \App\Enums\StatusUsulan::DITOLAK_KELURAHAN->value, \App\Enums\StatusUsulan::DITOLAK_KECAMATAN->value, \App\Enums\StatusUsulan::DITOLAK_SKPD->value, \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_WARGA->value, \App\Enums\StatusUsulan::DIARSIPKAN->value];

        $overdueQuery = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->whereNotNull('sla_deadline')->where('sla_deadline', '<', now())->whereNotIn('status', $statusAkhir)->with(['wilayah.induk', 'kategoriItem']);
        $totalOverdue = (clone $overdueQuery)->count();
        $overdue = $overdueQuery->orderBy('sla_deadline', 'asc')->paginate(10, ['*'], 'page_overdue');
        $hampirOverdue = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->whereNotNull('sla_deadline')->whereBetween('sla_deadline', [now(), now()->addDays(3)])->whereNotIn('status', $statusAkhir)->count();
        $onTrack = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->whereNotNull('sla_deadline')->where('sla_deadline', '>', now()->addDays(3))->whereNotIn('status', $statusAkhir)->count();

        $skpdSlow = PenerusanSkpd::whereHas('usulan', fn($q) => $q->where('tenant_id', $tenantId))->where('status_tanggapan', \App\Enums\StatusTanggapan::MENUNGGU->value)->whereNotNull('sla_deadline')->where('sla_deadline', '<', now())->with('skpd')->get()
            ->groupBy('id_skpd')->map(fn($items) => (object)['id' => $items->first()->id_skpd, 'skpd' => $items->first()->skpd, 'total' => $items->count()])->sortByDesc('total')->values();

        return view('operator.eksekutif.sla', compact('tahunAktif', 'totalOverdue', 'hampirOverdue', 'onTrack', 'overdue', 'skpdSlow'));
    }

    public function nudge(Request $request, $id_skpd)
    {
        if (!in_array(auth()->user()->role, [\App\Enums\Role::EKSEKUTIF, \App\Enums\Role::BAPPEDA, \App\Enums\Role::ADMIN])) { abort(403); }
        $skpd = Skpd::where('tenant_id', auth()->user()->tenant_id)->findOrFail($id_skpd);
        $operators = User::where('role', \App\Enums\Role::OP_SKPD->value)->where('id_skpd', $skpd->id)->where('aktif', true)->get();
        foreach ($operators as $op) {
            Notifikasi::create([
                'tenant_id' => auth()->user()->tenant_id, 'id_user' => $op->id, 'id_usulan' => null, 'jenis' => 'SLA_HAMPIR_HABIS',
                'pesan' => 'PERINGATAN: Terdapat usulan yang melewati batas waktu (SLA). Mohon segera ditindaklanjuti.',
                'url' => route('operator.skpd.antrean'), 'kanal' => 'IN_APP', 'terkirim_pada' => now(),
            ]);
        }
        return back()->with('sukses', 'Peringatan berhasil dikirim ke Operator ' . $skpd->nama);
    }

    public function analisis()
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();

        $totalUsulanAll = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->count();
        
        $sasaranStats = VisiMisi::where('tenant_id', $tenantId)
            ->where('level', 'SASARAN')
            ->where('tahun_mulai', '<=', $tahunAktif)
            ->where('tahun_akhir', '>=', $tahunAktif)
            ->withCount(['aiUsulans' => function($q) use ($tenantId, $tahunAktif) {
                $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif);
            }])
            ->orderBy('id')
            ->get()
            ->map(function($sasaran) use ($totalUsulanAll) {
                $sasaran->total_usulan_ai = $sasaran->ai_usulans_count;
                $sasaran->persen_ai = $totalUsulanAll > 0 ? round(($sasaran->total_usulan_ai / $totalUsulanAll) * 100, 1) : 0;
                return $sasaran;
            });

        $usulanBelumTerpetakan = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->whereNull('ai_sasaran_id')->count();
        $persenBelumTerpetakan = $totalUsulanAll > 0 ? round(($usulanBelumTerpetakan / $totalUsulanAll) * 100, 1) : 0;

        // Ambil waktu terakhir
        $lastSasaran = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->max('ai_dianalisis_pada');
        $terakhirDiperbarui = $lastSasaran ? \Carbon\Carbon::parse($lastSasaran) : null;

        return view('operator.eksekutif.analisis', compact(
            'tahunAktif', 'sasaranStats', 'totalUsulanAll', 'usulanBelumTerpetakan', 'persenBelumTerpetakan', 'terakhirDiperbarui'
        ));
    }

    public function analisisPerencanaan()
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();

        $relevansiQuery = EvaluasiRelevansi::whereHas('konsepKelurahan', fn($q) => $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif));
        
        $totalDievaluasi = (clone $relevansiQuery)->count();
        $avgSkor = $totalDievaluasi > 0 ? round((clone $relevansiQuery)->avg('skor_relevansi'), 1) : 0;
        
        $kategoriCount = (clone $relevansiQuery)->select('kategori', DB::raw('count(*) as total'))->groupBy('kategori')->pluck('total', 'kategori');
        
        $sangatRelevan = $kategoriCount['SANGAT_RELEVAN'] ?? 0;
        $cukup = $kategoriCount['CUKUP'] ?? 0;
        $kurang = $kategoriCount['KURANG'] ?? 0;

        $persenSangat = $totalDievaluasi > 0 ? round(($sangatRelevan / $totalDievaluasi) * 100) : 0;
        $persenCukup = $totalDievaluasi > 0 ? round(($cukup / $totalDievaluasi) * 100) : 0;
        $persenKurang = $totalDievaluasi > 0 ? round(($kurang / $totalDievaluasi) * 100) : 0;

        $kualitas = KonsepKelurahan::with(['wilayah.induk', 'kampung', 'evaluasiRelevansi'])
            ->where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif)
            ->get()
            ->map(function($konsep) {
                $avgRelevansi = $konsep->evaluasiRelevansi->avg('skor_relevansi') ?? 0;
                $skorTeks = 0;
                if (!empty(strip_tags($konsep->tema_utama ?? ''))) $skorTeks += 50;
                if (!empty(strip_tags($konsep->lokasi_prioritas_utama ?? ''))) $skorTeks += 50;
                $jmlKampung = $konsep->kampung->count();
                $skorKampung = min(100, ($jmlKampung / 5) * 100);
                $skorAkhir = ($avgRelevansi * 0.5) + ($skorTeks * 0.25) + ($skorKampung * 0.25);

                return (object)[
                    'id' => $konsep->id,
                    'kelurahan' => $konsep->wilayah->nama ?? '-',
                    'kecamatan' => $konsep->wilayah->induk->nama ?? '-',
                    'skor_relevansi' => round($avgRelevansi, 1),
                    'skor_teks' => $skorTeks,
                    'jml_kampung' => $jmlKampung,
                    'skor_akhir' => round($skorAkhir, 1),
                ];
            })->sortByDesc('skor_akhir')->values();

        $lastRelevansi = EvaluasiRelevansi::whereHas('konsepKelurahan', fn($q) => $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif))->max('updated_at');
        $terakhirDiperbarui = $lastRelevansi ? \Carbon\Carbon::parse($lastRelevansi) : null;

        return view('operator.eksekutif.analisis-perencanaan', compact(
            'tahunAktif', 'totalDievaluasi', 'avgSkor', 'persenSangat', 'persenCukup', 'persenKurang', 'kualitas', 'terakhirDiperbarui'
        ));
    }

    public function analisisKampung()
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();

        $kualitasKampung = KonsepKampung::whereHas('konsepKelurahan', function($q) use ($tenantId, $tahunAktif) {
                $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif);
            })
            ->whereNotNull('ai_dianalisis_pada')
            ->with('konsepKelurahan.wilayah')
            ->get()
            ->map(function($k) {
                return (object)[
                    'id' => $k->id,
                    'kampung' => $k->nama_kampung,
                    'kelurahan' => $k->konsepKelurahan->wilayah->nama ?? '-',
                    'skor_kualitas' => $k->ai_skor_kualitas,
                    'skor_keselarasan' => $k->ai_skor_keselarasan,
                    'catatan' => $k->ai_catatan,
                ];
            })->sortBy('skor_kualitas')->values();

        $rataKualitasKampung = $kualitasKampung->count() > 0 ? round($kualitasKampung->avg('skor_kualitas'), 1) : 0;
        $kampungAsalAsalan = $kualitasKampung->where('skor_kualitas', '<', 60)->count();

        $lastKampung = KonsepKampung::whereHas('konsepKelurahan', function($q) use ($tenantId, $tahunAktif) {
                $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif);
            })->max('ai_dianalisis_pada');
        $terakhirDiperbarui = $lastKampung ? \Carbon\Carbon::parse($lastKampung) : null;

        return view('operator.eksekutif.analisis-kampung', compact(
            'tahunAktif', 'kualitasKampung', 'rataKualitasKampung', 'kampungAsalAsalan', 'terakhirDiperbarui'
        ));
    }

    public function semuaIsu(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();
        
        $jenis = 'SEMUA_ISU';
        $tahunPilih = (int) $request->query('tahun', $tahunAktif);
        $versiPilih = $request->query('versi'); 

        // 1. Cek Ketersediaan Arsip
        $queryArsip = \App\Models\LaporanRingkasan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunPilih)->where('jenis_laporan', $jenis);
            
        if ($versiPilih) {
            $arsip = (clone $queryArsip)->where('versi', $versiPilih)->first();
        } else {
            $arsip = (clone $queryArsip)->orderByDesc('versi')->first();
        }
        
        $listVersi = (clone $queryArsip)->orderByDesc('versi')->get(['versi', 'catatan_versi', 'created_at']);
        $tahunTersedia = \App\Models\Usulan::where('tenant_id', $tenantId)->distinct()->orderByDesc('tahun_siklus')->pluck('tahun_siklus');
        if (!$tahunTersedia->contains($tahunAktif)) { $tahunTersedia->push($tahunAktif); }

        $isArsip = $arsip !== null;

        // 2. Logika Ambil Data
        if ($isArsip) {
            $semuaIsu = $arsip->kpi_json; // Array dari JSON
            $totalUsulan = $semuaIsu['total_usulan'] ?? 0;
            $semuaIsu = $semuaIsu['data'] ?? [];
            
            // Paginasi manual untuk array
            $page = $request->get('page', 1);
            $perPage = 25;
            $offset = ($page - 1) * $perPage;
            $semuaIsu = new \Illuminate\Pagination\LengthAwarePaginator(
                array_slice($semuaIsu, $offset, $perPage),
                count($semuaIsu), $perPage, $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $totalUsulan = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunPilih)->count();
            
            $semuaIsuQuery = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunPilih)
                ->select('nama_item_snapshot', DB::raw('count(*) as total'))
                ->whereNotNull('nama_item_snapshot')->groupBy('nama_item_snapshot')->orderByDesc('total')->get();
                
            // Cache data mentah (tanpa paginasi) untuk keperluan arsip
            $rawData = $semuaIsuQuery->map(fn($i) => ['nama' => $i->nama_item_snapshot, 'total' => (int) $i->total])->toArray();
            Cache::put("exec_{$jenis}_{$tenantId}_{$tahunPilih}", [
                'data' => $rawData,
                'total_usulan' => $totalUsulan
            ], now()->addDays(30));

            // Paginasi
            $page = $request->get('page', 1);
            $perPage = 25;
            $offset = ($page - 1) * $perPage;
            $semuaIsu = new \Illuminate\Pagination\LengthAwarePaginator(
                array_slice($rawData, $offset, $perPage),
                count($rawData), $perPage, $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
            
            // Ubah item paginator menjadi object agar view seragam
            $semuaIsu->getCollection()->transform(fn($item) => (object) $item);
        }

        if ($isArsip) {
            $semuaIsu->getCollection()->transform(fn($item) => (object) $item);
        }

        return view('operator.eksekutif.semua-isu', [
            'tahunAktif' => $tahunPilih,
            'tahunPilih' => $tahunPilih,
            'tahunTersedia' => $tahunTersedia,
            'jenisLaporan' => $jenis,
            'isArsip' => $isArsip,
            'arsip' => $arsip,
            'listVersi' => $listVersi,
            'semuaIsu' => $semuaIsu,
            'totalUsulan' => $totalUsulan,
            'namaPemda' => tenant_aktif()?->nama_pemda ?? 'Pemerintah Daerah',
            'namaAplikasi' => \App\Models\PengaturanUmum::getData($tenantId)->nama_aplikasi ?? 'AYO',
        ]);
    }

    public function detailIsu(Request $request, $namaIsu)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();
        $namaIsu = urldecode($namaIsu);
        
        // Buat jenis laporan dinamis, misal: ISU_PENINGKATAN_JALAN
        $jenisLaporan = 'ISU_' . substr(strtoupper(\Illuminate\Support\Str::slug($namaIsu, '_')), 0, 40);

        $tahunPilih = (int) $request->query('tahun', $tahunAktif);
        $versiPilih = $request->query('versi'); 

        // 1. Cek Ketersediaan Arsip
        $queryArsip = \App\Models\LaporanRingkasan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunPilih)->where('jenis_laporan', $jenisLaporan);
            
        if ($versiPilih) {
            $arsip = (clone $queryArsip)->where('versi', $versiPilih)->first();
        } else {
            $arsip = (clone $queryArsip)->orderByDesc('versi')->first();
        }
        
        $listVersi = (clone $queryArsip)->orderByDesc('versi')->get(['versi', 'catatan_versi', 'created_at']);
        $tahunTersedia = Usulan::where('tenant_id', $tenantId)->distinct()->orderByDesc('tahun_siklus')->pluck('tahun_siklus');
        if (!$tahunTersedia->contains($tahunAktif)) { $tahunTersedia->push($tahunAktif); }

        $isArsip = $arsip !== null;

        // 2. Ambil Data
        if ($isArsip) {
            $data = $arsip->kpi_json;
            $totalIsu = $data['total_isu'] ?? 0;
            $sebaranWilayah = collect($data['sebaran_wilayah'] ?? [])->map(fn($item) => (object) $item);
        } else {
            $queryIsu = Usulan::where('usulan.tenant_id', $tenantId)->where('usulan.tahun_siklus', $tahunPilih)->where('usulan.nama_item_snapshot', $namaIsu);
            $totalIsu = $queryIsu->count();
            
            // Menggunakan JOIN agar relasi wilayah dan induk pasti terbaca
            $sebaranWilayahData = $queryIsu->join('wilayah', 'usulan.id_wilayah', '=', 'wilayah.id')
                ->leftJoin('wilayah as induk', 'wilayah.id_induk', '=', 'induk.id')
                ->select('wilayah.nama as nama_wilayah', 'induk.nama as nama_induk', DB::raw('count(*) as total'))
                ->groupBy('wilayah.id', 'wilayah.nama', 'induk.nama')
                ->orderByDesc('total')->get()
                ->map(function($item) use ($totalIsu) { 
                    return [ 
                        'total' => $item->total,
                        'persen' => $totalIsu > 0 ? round(($item->total / $totalIsu) * 100, 1) : 0,
                        'wilayah' => [
                            'nama' => $item->nama_wilayah ?? '-',
                            'induk' => ['nama' => $item->nama_induk ?? '-']
                        ]
                    ]; 
                });
            
            // Simpan ke cache untuk keperluan Bekukan
            Cache::put("exec_{$jenisLaporan}_{$tenantId}_{$tahunPilih}", [
                'total_isu' => $totalIsu,
                'sebaran_wilayah' => $sebaranWilayahData->toArray()
            ], now()->addDays(30));

            // Ubah ke object HANYA untuk dikirim ke view web
            $sebaranWilayah = $sebaranWilayahData->map(fn($item) => (object) $item);
        }

        return view('operator.eksekutif.detail-isu', [
            'tahunAktif' => $tahunPilih, 'tahunPilih' => $tahunPilih, 'tahunTersedia' => $tahunTersedia,
            'jenisLaporan' => $jenisLaporan, 'isArsip' => $isArsip, 'arsip' => $arsip, 'listVersi' => $listVersi,
            'namaIsu' => $namaIsu, 'totalIsu' => $totalIsu, 'sebaranWilayah' => $sebaranWilayah,
            'namaPemda' => tenant_aktif()?->nama_pemda ?? 'Pemerintah Daerah',
            'namaAplikasi' => \App\Models\PengaturanUmum::getData($tenantId)->nama_aplikasi ?? 'AYO',
        ]);
    }

    public function perbandinganPeriode()
    {
        $tenantId = auth()->user()->tenant_id;
        $periodes = VisiMisi::where('tenant_id', $tenantId)->select('tahun_mulai', 'tahun_akhir')->distinct()->orderByDesc('tahun_mulai')->take(2)->get()->sortBy('tahun_mulai')->values();
        if ($periodes->count() < 2) { return view('operator.eksekutif.perbandingan-periode', [ 'periodes' => $periodes, 'isEmpty' => true ]); }

        $periodeLama = $periodes[0];
        $periodeBaru = $periodes[1];

        $data = [];
        foreach ([$periodeLama, $periodeBaru] as $p) {
            $totUsulan = Usulan::where('tenant_id', $tenantId)->whereBetween('tahun_siklus', [$p->tahun_mulai, $p->tahun_akhir])->count();
            $usulans = Usulan::with('kategoriItem.visiMisi')->where('tenant_id', $tenantId)->whereBetween('tahun_siklus', [$p->tahun_mulai, $p->tahun_akhir])->get();
            $visiCounter = [];
            foreach ($usulans as $u) {
                $rootPrimer = $u->kategoriItem?->visiMisi?->rootVisi();
                if ($rootPrimer) { $visiCounter[$rootPrimer->nama] = ($visiCounter[$rootPrimer->nama] ?? 0) + 1; }
            }
            $visiStats = collect($visiCounter)->map(fn($total, $nama) => [ 'visi' => $nama, 'total' => $total, 'persen' => $totUsulan > 0 ? round(($total / $totUsulan) * 100, 1) : 0 ])->sortByDesc('total')->values();
            $data[$p->tahun_mulai] = [ 'label' => "{$p->tahun_mulai}-{$p->tahun_akhir}", 'total_usulan' => $totUsulan, 'visi_stats' => $visiStats ];
        }

        $insightAi = null;
        try {
            $prompt = "Buat analisis singkat 2-3 kalimat berdasarkan data tren usulan warga berikut:\n";
            $prompt .= "Periode {$data[$periodeLama->tahun_mulai]['label']}: " . $data[$periodeLama->tahun_mulai]['visi_stats']->map(fn($v) => "{$v['visi']} ({$v['persen']}%)")->implode(', ') . ".\n";
            $prompt .= "Periode {$data[$periodeBaru->tahun_mulai]['label']}: " . $data[$periodeBaru->tahun_mulai]['visi_stats']->map(fn($v) => "{$v['visi']} ({$v['persen']}%)")->implode(', ') . ".\n";
            $prompt .= "Analisis pergeseran tren dan berikan kesimpulan untuk Kepala Daerah.";
            $insightAi = app(\App\Services\AiMatchingService::class)->generateInsight($prompt);
            if (is_string($insightAi) && (trim($insightAi) === '' || str_contains($insightAi, 'Gagal menganalisis'))) { $insightAi = null; }
        } catch (\Throwable $e) { \Log::warning('Gagal generate insight: ' . $e->getMessage()); $insightAi = null; }

        return view('operator.eksekutif.perbandingan-periode', compact('periodes', 'data', 'periodeLama', 'periodeBaru', 'insightAi') + ['isEmpty' => false]);
    }

    public function cascadingAlignment()
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();

        // 1. Ambil semua sasaran urut berdasarkan ID
        $sasarans = VisiMisi::where('tenant_id', $tenantId)
            ->where('level', 'SASARAN')
            ->where('tahun_mulai', '<=', $tahunAktif)
            ->where('tahun_akhir', '>=', $tahunAktif)
            ->withCount([
                'kelurahans' => fn($q) => $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif),
                'aiUsulans' => fn($q) => $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)
            ])
            ->orderBy('id')
            ->get();

        // 2. Transformasi data: Masking ID ke urutan 1,2,3...
        $chartData = $sasarans->values()->map(function($s, $index) {
            return (object)[
                'no_urut' => $index + 1,
                'id_asli' => $s->id,
                'nama' => $s->nama,
                'kelurahan' => $s->kelurahans_count,
                'usulan' => $s->ai_usulans_count ?? 0, // Pastikan 0 jika tidak ada
            ];
        });

        $unmappedKelurahan = KonsepKelurahan::with(['wilayah.induk'])
            ->where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif)
            ->whereNull('ai_sasaran_id')
            ->get();

        return view('operator.eksekutif.cascading-alignment', compact('chartData', 'unmappedKelurahan', 'tahunAktif'));
    }

    public function cascadingSasaran($sasaranId)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();
        
        $sasaran = VisiMisi::with(['parents.parent'])->where('tenant_id', $tenantId)->findOrFail($sasaranId);
        
        // 1. Hitung Total Keseluruhan untuk Header
        $totalKelurahanSasaran = KonsepKelurahan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif)
            ->where('ai_sasaran_id', $sasaranId)
            ->count();

        $totalUsulanSasaran = Usulan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif)
            ->where('ai_sasaran_id', $sasaranId)
            ->count();

        // 2. Ambil Data Kelurahan dengan Pagination & Sorting
        $kelurahans = KonsepKelurahan::with(['wilayah.induk'])
            ->where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif)
            ->where('ai_sasaran_id', $sasaranId)
            ->withCount([
                'kampung',
                'usulans as total_usulan_sasaran' => function($q) use ($sasaranId) {
                    $q->where('ai_sasaran_id', $sasaranId);
                }
            ])
            ->orderByDesc('total_usulan_sasaran') // Urutkan Usulan Terbanyak
            ->orderByDesc('ai_skor_sasaran')      // Jika Usulan sama, urutkan Skor AI tertinggi
            ->paginate(15); // Tampilkan 15 baris per halaman

        return view('operator.eksekutif.cascading-sasaran', compact('sasaran', 'kelurahans', 'totalUsulanSasaran', 'totalKelurahanSasaran'));
    }

    public function cascadingKelurahan($kelurahanId)
    {
        $tenantId = auth()->user()->tenant_id;
        $kelurahan = KonsepKelurahan::with(['wilayah.induk', 'kampung'])
            ->where('tenant_id', $tenantId)
            ->findOrFail($kelurahanId);

        return view('operator.eksekutif.cascading-kelurahan', compact('kelurahan'));
    }

    public function sasaranKhusus(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahun = (int) $request->query('tahun', tahun_siklus_aktif());
        $kecamatanId = $request->query('kecamatan');
        $kelurahanId = $request->query('kelurahan');
        $kampungId = $request->query('kampung');

        $query = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahun);

        // Filter wilayah cascading
        if ($kampungId) {
            $query->where('id_kampung', $kampungId);
        } elseif ($kelurahanId) {
            $query->where('id_wilayah', $kelurahanId);
        } elseif ($kecamatanId) {
            $kelurahanIds = \App\Models\Wilayah::where('id_induk', $kecamatanId)->pluck('id')->toArray();
            $query->where(function($q) use ($kecamatanId, $kelurahanIds) {
                $q->where('id_wilayah', $kecamatanId)->orWhereIn('id_wilayah', $kelurahanIds);
            });
        }

        $totalUsulan = (clone $query)->count();

        // Rumus Anggaran Efektif (prioritas pagu, fallback ke estimasi)
        $rumusAnggaran = "(CASE 
            WHEN (COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)) > 0 
            THEN (COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0))
            ELSE (CASE
                WHEN sumber_usulan = 'WARGA'
                    AND COALESCE(estimasi_harga_warga, 0) > 0
                    THEN estimasi_harga_warga
                WHEN sumber_usulan IN ('KELURAHAN', 'KECAMATAN')
                    AND COALESCE(estimasi_harga_operator, 0) > 0
                    THEN estimasi_harga_operator
                ELSE (
                    COALESCE(volume_nilai,0) *
                    ((COALESCE(harga_satuan_min_snapshot,0) +
                    COALESCE(harga_satuan_max_snapshot,0)) / 2)
                )
            END)
        END)";

        $totalAnggaran = (clone $query)->sum(DB::raw($rumusAnggaran));

        // Total usulan dengan minimal 1 sasaran khusus
        $totalUsulanKhusus = (clone $query)->where(function($q) {
            $q->where('sasaran_lansia', true)
              ->orWhere('sasaran_perempuan', true)
              ->orWhere('sasaran_anak', true)
              ->orWhere('sasaran_difabel', true)
              ->orWhere('sasaran_miskin', true);
        })->count();

        // Data per sasaran
        $sasaranList = [
            ['key' => 'lansia', 'label' => 'Lansia', 'color' => '#F59E0B'],
            ['key' => 'perempuan', 'label' => 'Perempuan', 'color' => '#EC4899'],
            ['key' => 'anak', 'label' => 'Anak', 'color' => '#10B981'],
            ['key' => 'difabel', 'label' => 'Difabel', 'color' => '#8B5CF6'],
            ['key' => 'miskin', 'label' => 'Miskin', 'color' => '#EF4444'],
        ];

        $sasaranStats = [];
        foreach ($sasaranList as $s) {
            $count = (clone $query)->where('sasaran_' . $s['key'], true)->count();
            $anggaran = (clone $query)->where('sasaran_' . $s['key'], true)->sum(DB::raw($rumusAnggaran));
            $sasaranStats[] = [
                'key' => $s['key'],
                'label' => $s['label'],
                'color' => $s['color'],
                'count' => $count,
                'percent' => $totalUsulan > 0 ? round(($count / $totalUsulan) * 100, 1) : 0,
                'anggaran' => $anggaran,
                'anggaran_percent' => $totalAnggaran > 0 ? round(($anggaran / $totalAnggaran) * 100, 1) : 0,
            ];
        }

        // Data dropdown cascading
        $kecamatans = \App\Models\Wilayah::where('tenant_id', $tenantId)->where('level', 'KECAMATAN')->orderBy('nama')->get();
        $kelurahans = \App\Models\Wilayah::where('tenant_id', $tenantId)->where('level', 'KELURAHAN')->orderBy('nama')->get();
        $kampungs = \App\Models\Wilayah::where('tenant_id', $tenantId)->where('level', 'KAMPUNG')->orderBy('nama')->get();
        $tahunTersedia = Usulan::where('tenant_id', $tenantId)->distinct()->orderByDesc('tahun_siklus')->pluck('tahun_siklus');
        if (!$tahunTersedia->contains($tahun)) $tahunTersedia->push($tahun);

        return view('operator.eksekutif.sasaran-khusus', compact(
            'tahun', 'tahunTersedia', 'kecamatanId', 'kelurahanId', 'kampungId',
            'totalUsulan', 'totalAnggaran', 'totalUsulanKhusus', 'sasaranStats',
            'kecamatans', 'kelurahans', 'kampungs'
        ));
    }

    private function generateDataSektoral($tenantId, $tahun)
    {
        $cacheKey = "ai_sektoral_{$tenantId}_{$tahun}";
        $fingerprint = md5(
            \App\Models\Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahun)->max('updated_at') . 
            \App\Models\SektoralKategoriMapping::where('tenant_id', $tenantId)->max('updated_at') . 
            $tahun
        );

        $cachedData = \Illuminate\Support\Facades\Cache::get($cacheKey);
        if ($cachedData && $cachedData['fingerprint'] === $fingerprint) {
            return $cachedData['data'];
        }

        // 1. Query A: Usulan Warga per Kategori
        $usulanPerKategori = \App\Models\Usulan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahun)
            ->whereNotNull('id_kategori_item')
            ->select('id_kategori_item', \Illuminate\Support\Facades\DB::raw('count(*) as total'))
            ->groupBy('id_kategori_item')
            ->with('kategoriItem:id,nama_kategori')
            ->get();

        // 2. Query B: Data Sektoral (PRIORITASKAN MANUAL)
        // Hanya ambil nilai yang BELUM di-override (di_override_at = null)
        $sektoralData = \App\Models\SektoralDataset::where('tenant_id', $tenantId)
            ->with([
                'nilais' => function($q) {
                    $q->whereNull('di_override_at')->orderBy('tahun');
                },
                'indikators' => function($q) {
                    $q->whereNull('di_override_at')->orderBy('tahun')->with('wilayah:id,nama');
                },
                'opd:id,nama'
            ])
            ->where(function($q) use ($usulanPerKategori) {
                // Hanya tarik dataset yang relevan dengan usulan warga ATAU dataset unggulan (seed/prioritas)
                $q->whereHas('mappings', function($m) use ($usulanPerKategori) {
                    $m->whereIn('id_kategori_item', $usulanPerKategori->pluck('id_kategori_item'));
                })->orWhereNull('id_api_satudata'); // Sertakan dataset Lokal/Seed
            })
            ->get();

        // 3. Query C: Mapping
        $mappings = \App\Models\SektoralKategoriMapping::where('tenant_id', $tenantId)
            ->whereIn('id_kategori_item', $usulanPerKategori->pluck('id_kategori_item'))
            ->with(['kategoriItem:id,nama_kategori', 'dataset:id,nama,satuan'])
            ->get();

        // 4. Susun Data Teks untuk AI (Prompt Context)
        $dataTeksUsulan = "";
        foreach ($usulanPerKategori as $u) {
            $dataTeksUsulan .= "- Kategori: " . ($u->kategoriItem->nama_kategori ?? 'Lainnya') . " | Total Usulan Warga: {$u->total}\n";
        }

        $dataTeksSektoral = "";
        foreach ($sektoralData as $ds) {
            $konsepText = $ds->konsep ? " (Konsep: {$ds->konsep})" : "";
            $interpText = $ds->interpretasi ? " (Interpretasi: {$ds->interpretasi})" : "";
            
            $dataTeksSektoral .= "Dataset: {$ds->nama} [{$ds->satuan}]{$konsepText}{$interpText}\n";
            
            foreach ($ds->nilais as $n) {
                if ($n->nilai === null || (float) $n->nilai == 0) continue; // <-- FILTER NILAI 0
                $kat = $n->kategori ? " [{$n->kategori}]" : "";
                $sum = $n->sumber_keterangan 
                    ? " (Sumber: {$n->sumber_keterangan})" 
                    : " (Sumber: " . ($n->sumber_data === 'MANUAL' ? 'Manual' : ($n->sumber_data === 'BPS' ? 'BPS' : 'API')) . ")";
                $dataTeksSektoral .= "  - Tahun {$n->tahun}{$kat}: {$n->nilai}{$sum}\n";
            }

            foreach ($ds->indikators as $ind) {
                if ($ind->nilai === null || (float) $ind->nilai == 0) continue; // <-- FILTER NILAI 0
                $sum = $ind->sumber_keterangan 
                    ? " (Sumber: {$ind->sumber_keterangan})" 
                    : " (Sumber: " . ($ind->sumber_data === 'MANUAL' ? 'Manual' : ($ind->sumber_data === 'BPS' ? 'BPS' : 'API')) . ")";
                $dataTeksSektoral .= "  - Tahun {$ind->tahun} - Kec. {$ind->wilayah->nama}: {$ind->nilai}{$sum}\n";
            }
            $dataTeksSektoral .= "\n";
        }

        $dataTeksMapping = "";
        foreach ($mappings as $m) {
            $dataTeksMapping .= "- Kategori '{$m->kategoriItem->nama_kategori}' berkorelasi dengan Dataset '{$m->dataset->nama}' (Relevansi: {$m->relevansi}%)\n";
        }

        // 5. Bangun Prompt AI
        $prompt = "Anda adalah Analis Data Perencanaan Pembangunan Daerah yang cerdas dan teliti.\n";
        $prompt .= "Tugas Anda adalah menemukan KORELASI, ANOMALI, KETIMPANGAN WILAYAH, dan memberikan REKOMENDASI kebijakan berdasarkan data usulan warga dan data indikator makro berikut.\n\n";

        $prompt .= "=== DATA A: USULAN WARGA (Tahun {$tahun}) ===\n";
        $prompt .= $dataTeksUsulan ?: "Tidak ada usulan warga.";
        $prompt .= "\n\n";

        $prompt .= "=== DATA B: INDIKATOR MAKRO & SEKTORAL ===\n";
        $prompt .= $dataTeksSektoral ?: "Tidak ada data indikator.";
        $prompt .= "\n\n";

        $prompt .= "=== DATA C: PEMETAAN RELEVANSI ===\n";
        $prompt .= $dataTeksMapping ?: "Belum ada pemetaan.";
        $prompt .= "\n\n";

        $prompt .= "PANDUAN ANALISIS:\n";
        $prompt .= "0. PERHATIKAN BAIK-BAIK teks '(Konsep: ...)' dan '(Interpretasi: ...)' pada setiap Dataset. Gunakan informasi tersebut untuk memahami satuan nilai (misal: apakah angkanya ribuan, jutaan, atau persen). JANGAN salah menafsirkan skala angka.\n";
        $prompt .= "1. Perhatikan 'Kategori' pada Data B. Bandingkan tren antar kategori (misal: jika PDRB Pertanian naik tapi usulan warga soal irigasi juga naik, sebutkan korelasinya).\n";
        $prompt .= "2. Jika melihat '(Sumber: Manual)' atau '(Sumber: BPS)' atau nama instansi spesifik, anggap data tersebut VALID dan PRIORITAS UTAMA dibanding data API biasa.\n";
        $prompt .= "3. Cari wilayah (kecamatan) dengan angka ekstrem (tertinggi/terendah) pada Data B, lalu hubungkan dengan jumlah usulan warga di wilayah tersebut (jika ada).\n";
        $prompt .= "4. JIKA DATA TIDAK CUKUP untuk menyimpulkan sesuatu, katakan 'Data belum memadai'. JANGAN BERHALUSINASI.\n\n";

        $prompt .= "KEMBALIKAN HANYA FORMAT JSON MURNI TANPA MARKDOWN DENGAN STRUKTUR BERIKUT:\n";
        $prompt .= "{\n";
        $prompt .= "  \"analisis_umum\": \"Narasi 2-3 paragraf...\",\n";
        $prompt .= "  \"analisis_ekonomi\": \"Narasi korelasi usulan warga dengan data ekonomi/PDRB/TPT...\",\n";
        $prompt .= "  \"analisis_sosial\": \"Narasi korelasi usulan warga dengan data kemiskinan/IPM/kesehatan...\",\n";
        $prompt .= "  \"analisis_budaya\": \"Narasi korelasi usulan warga dengan data pendidikan/kebudayaan...\",\n";
        $prompt .= "  \"analisis_lingkungan\": \"Narasi korelasi usulan warga dengan data lingkungan/infrastruktur...\",\n";
        $prompt .= "  \"anomali\": [ {\"tahun\": \"2024\", \"wilayah\": \"Mantrijeron\", \"fenomena\": \"...\", \"hipotesis\": \"...\", \"rekomendasi_anomali\": \"...\"} ],\n";
        $prompt .= "  \"ketimpangan_wilayah\": \"Narasi...\",\n";
        $prompt .= "  \"rekomendasi_utama\": [\"Poin 1\", \"Poin 2\", \"Poin 3\"]\n";
        $prompt .= "}";

        // 6. Panggil AI
        try {
            $aiService = app(\App\Services\AiMatchingService::class);
            $res = $aiService->analisisSektoral($prompt);
            $resClean = preg_replace('/```json/i', '', $res);
            $resClean = preg_replace('/```/', '', $resClean);
            $insight = json_decode(trim($resClean), true);

            if (!is_array($insight)) {
                throw new \Exception('Format JSON dari AI tidak valid.');
            }
        } catch (\Throwable $e) {
            \Log::error('Gagal generate insight sektoral: ' . $e->getMessage());
            // Fallback Graceful
            $insight = [
                'analisis_umum' => "Analisis AI tidak dapat dimuat saat ini. Silakan coba beberapa saat lagi.",
                'analisis_ekonomi' => "Data belum memadai.",
                'analisis_sosial' => "Data belum memadai.",
                'analisis_budaya' => "Data belum memadai.",
                'analisis_lingkungan' => "Data belum memadai.",
                'anomali' => [],
                'ketimpangan_wilayah' => "Data ketimpangan belum dapat dianalisis.",
                'rekomendasi_utama' => ["Lakukan pengecekan manual pada data indikator.", "Pastikan koneksi ke AI Server stabil."]
            ];
        }

        $result = [
            'insight' => $insight,
            'usulanPerKategori' => $usulanPerKategori->toArray(),
            'sektoralData' => $sektoralData->toArray(),
            'mappings' => $mappings->toArray(),
        ];

        \Illuminate\Support\Facades\Cache::put($cacheKey, [
            'fingerprint' => $fingerprint,
            'data' => $result
        ], now()->addDays(30));

        return $result;
    }

    public function insightSektoral(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();
        $jenis = 'SEKTORAL';
        $tahunPilih = (int) $request->query('tahun', $tahunAktif);
        $versiPilih = $request->query('versi');

        // 1. Cek Ketersediaan Arsip (Tambah parameter 'live' untuk memaksa mode Live)
        $liveMode = $request->query('live') == 1;
        
        // Definisikan query arsip di luar IF agar bisa dipakai untuk $listVersi
        $queryArsip = \App\Models\LaporanRingkasan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunPilih)->where('jenis_laporan', $jenis);
            
        if ($liveMode) {
            $arsip = null; // Paksa mode Live, abaikan arsip
        } else {
            if ($versiPilih) {
                $arsip = (clone $queryArsip)->where('versi', $versiPilih)->first();
            } else {
                $arsip = (clone $queryArsip)->orderByDesc('versi')->first();
            }
        }
        
        // Ambil list versi untuk dropdown (tetap butuh $queryArsip)
        $listVersi = (clone $queryArsip)->orderByDesc('versi')->get(['versi', 'catatan_versi', 'created_at']);
        $tahunTersedia = Usulan::where('tenant_id', $tenantId)->distinct()->orderByDesc('tahun_siklus')->pluck('tahun_siklus');
        if (!$tahunTersedia->contains($tahunAktif)) { $tahunTersedia->push($tahunAktif); }

        $isArsip = $arsip !== null;
        $viewData = [];

        // 2. Jika Arsip Ada, Tampilkan dari JSON
        if ($isArsip) {
            $viewData['insight'] = $arsip->narasi_json;
            $viewData['usulanPerKategori'] = $arsip->kpi_json['usulanPerKategori'] ?? [];
            $viewData['sektoralData'] = $arsip->kpi_json['sektoralData'] ?? [];
            $viewData['mappings'] = $arsip->kpi_json['mappings'] ?? [];
        } else {
            // Jika Live, Generate AI (Cek apakah user minta refresh)
            $forceRefresh = $request->query('refresh') == 1;
            $viewData = $this->generateDataSektoral($tenantId, $tahunPilih, $forceRefresh);
        }

        return view('operator.eksekutif.insight-sektoral', array_merge($viewData, [
            'tahunAktif' => $tahunPilih,
            'tahunPilih' => $tahunPilih,
            'namaPemda' => tenant_aktif()?->nama_pemda ?? 'Pemerintah Daerah',
            'namaAplikasi' => \App\Models\PengaturanUmum::getData($tenantId)->nama_aplikasi ?? 'AYO',
            'isArsip' => $isArsip,
            'arsip' => $arsip,
            'listVersi' => $listVersi,
            'tahunTersedia' => $tahunTersedia,
            'jenisLaporan' => $jenis
        ]));
    }

    // =========================================================================
    // FASE 13: ANALISIS TEMATIK BEBAS
    // =========================================================================

    public function analisisTematik(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        
        $query = \App\Models\AnalisisTematikRiwayat::where('tenant_id', $tenantId)->with('user');

        // Filter Tema (Exact Match)
        if ($request->filled('search_tema')) {
            $query->where('judul_tema', $request->search_tema);
        }
        
        // Filter Pembuat
        if ($request->filled('search_user')) {
            $query->where('id_user', $request->search_user);
        }

        $riwayats = $query->orderByDesc('created_at')->paginate(12)->withQueryString();

        // Jika AJAX, kembalikan partial view
        if ($request->ajax()) {
            return response()->view('operator.eksekutif._analisis-tematik-table', compact('riwayats'));
        }

        return view('operator.eksekutif.analisis-tematik', compact('riwayats'));
    }

    public function filterOptionsTematik()
    {
        try {
            $tenantId = auth()->user()->tenant_id;
            
            $temas = \App\Models\AnalisisTematikRiwayat::where('tenant_id', $tenantId)
                ->distinct()->pluck('judul_tema')->toArray();
                
            // Ambil ID user yang punya riwayat, lalu ambil nama user-nya
            $userIds = \App\Models\AnalisisTematikRiwayat::where('tenant_id', $tenantId)
                ->distinct()->pluck('id_user')->toArray();
                
            $users = \App\Models\User::whereIn('id', $userIds)
                ->get(['id', 'name'])
                ->toArray();

            return response()->json([
                'temas' => $temas,
                'users' => $users,
            ]);
        } catch (\Throwable $e) {
            \Log::error('Gagal load filter options: ' . $e->getMessage());
            // Mengembalikan array kosong alih-alih error 500 agar JS tidak crash
            return response()->json([
                'temas' => [],
                'users' => [],
                'error_debug' => $e->getMessage()
            ]);
        }
    }

    public function viewAnalisisTematik($id)
    {
        $tenantId = auth()->user()->tenant_id;
        $riwayat = \App\Models\AnalisisTematikRiwayat::where('tenant_id', $tenantId)->with('user')->findOrFail($id);
        
        // Ambil 5 analisis lain (selain yang sedang dilihat)
        $analisisTerkait = \App\Models\AnalisisTematikRiwayat::where('tenant_id', $tenantId)
            ->where('id', '!=', $id)
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        $isOwner = auth()->id() === $riwayat->id_user;
        $tahunAktif = tahun_siklus_aktif();

        return view('operator.eksekutif.analisis-tematik-view', compact('riwayat', 'analisisTerkait', 'isOwner', 'tahunAktif'));
    }

    public function prosesAnalisisTematik(Request $request)
    {
        $request->validate(['tema' => 'required|string|max:255']);
        $tema = $request->input('tema');
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();

        $hasilAi = $this->generateAiTematik($tema, $tenantId, $tahunAktif);
        
        if (isset($hasilAi['error'])) {
            return back()->with('error', $hasilAi['error']);
        }

        $riwayat = \App\Models\AnalisisTematikRiwayat::create([
            'tenant_id' => $tenantId,
            'id_user' => auth()->id(),
            'judul_tema' => $tema,
            'hasil_json' => $hasilAi['hasil'],
            'anomali_json' => $hasilAi['anomali'],
        ]);

        return redirect()->route('eksekutif.analisis-tematik.view', $riwayat->id)->with('sukses', "Analisis untuk tema '{$tema}' berhasil dibuat.");
    }

    public function refreshAnalisisTematik($id)
    {
        $riwayat = \App\Models\AnalisisTematikRiwayat::where('tenant_id', auth()->user()->tenant_id)->findOrFail($id);
        
        if (auth()->id() !== $riwayat->id_user) {
            return back()->with('error', 'Hanya pembuat analisis yang dapat me-refresh hasil.');
        }

        $tema = $riwayat->judul_tema;
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();

        $hasilAi = $this->generateAiTematik($tema, $tenantId, $tahunAktif);

        if (isset($hasilAi['error'])) {
            return back()->with('error', $hasilAi['error']);
        }

        $riwayat->update([
            'hasil_json' => $hasilAi['hasil'],
            'anomali_json' => $hasilAi['anomali'],
        ]);

        return back()->with('sukses', "Analisis untuk tema '{$tema}' berhasil di-refresh.");
    }

    public function hapusRiwayatTematik($id)
    {
        $riwayat = \App\Models\AnalisisTematikRiwayat::where('tenant_id', auth()->user()->tenant_id)->findOrFail($id);
        
        if (auth()->id() !== $riwayat->id_user) {
            return back()->with('error', 'Hanya pembuat analisis yang dapat menghapus riwayat.');
        }
        
        $riwayat->delete();
        return redirect()->route('eksekutif.analisis-tematik')->with('sukses', 'Riwayat analisis berhasil dihapus.');
    }

    // Helper AI Tematik
    private function generateAiTematik($tema, $tenantId, $tahunAktif)
    {
        $totalUsulan = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->count();
        $topKategori = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)
            ->select('nama_item_snapshot', DB::raw('count(*) as total'))
            ->whereNotNull('nama_item_snapshot')->groupBy('nama_item_snapshot')->orderByDesc('total')->take(10)->get();

        $usulanSpesifik = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)
            ->where('permasalahan', 'ilike', '%' . $tema . '%')
            ->select('nama_item_snapshot', DB::raw('count(*) as total'))
            ->groupBy('nama_item_snapshot')->orderByDesc('total')->take(5)->get();

        // Hanya ambil dataset yang punya nilai > 0 agar tidak menarik dataset kosong
        $sektoralData = \App\Models\SektoralDataset::where('tenant_id', $tenantId)
            ->with(['nilais' => fn($q) => $q->whereNull('di_override_at')->orderBy('tahun')])
            ->whereHas('nilais', function($q) {
                $q->whereNull('di_override_at')->where('nilai', '>', 0);
            })
            ->take(20)->get();

        $dataTeksUsulan = $topKategori->map(fn($u) => "- Kategori: {$u->nama_item_snapshot} | Total: {$u->total} usulan")->implode("\n");
        $dataTeksSpesifik = $usulanSpesifik->isEmpty() ? "Tidak ada usulan yang secara eksplisit menyebut kata '{$tema}'." 
            : $usulanSpesifik->map(fn($u) => "- {$u->nama_item_snapshot}: {$u->total} usulan")->implode("\n");

        $dataTeksSektoral = "";
        foreach ($sektoralData as $ds) {
            $konsepText = $ds->konsep ? " (Konsep: {$ds->konsep})" : "";
            $interpText = $ds->interpretasi ? " (Interpretasi: {$ds->interpretasi})" : "";
            
            $sumberLabel = $ds->sumber === 'BPS' ? '[BPS]' : ($ds->sumber === 'LOKAL' ? '[LOKAL]' : '[API]');
            $dataTeksSektoral .= "Dataset {$sumberLabel}: {$ds->nama} [{$ds->satuan}]{$konsepText}{$interpText}\n";
            
            foreach ($ds->nilais as $n) {
                if ($n->nilai === null || (float) $n->nilai == 0) continue; // <-- FILTER NILAI 0
                $kat = $n->kategori ? " [{$n->kategori}]" : "";
                $src = $n->sumber_keterangan 
                    ? " (Sumber: {$n->sumber_keterangan})" 
                    : " (Sumber: " . ($n->sumber_data === 'MANUAL' ? 'Manual' : ($n->sumber_data === 'BPS' ? 'BPS' : 'API')) . ")";
                $dataTeksSektoral .= "  - {$n->tahun}{$kat}: {$n->nilai}{$src}\n";
            }
        }

        $prompt = "Anda adalah Analis Perencanaan Pembangunan Daerah. Lakukan analisis tematik mendalam berdasarkan TEMA: \"{$tema}\".\n\n";
        $prompt .= "0. PERHATIKAN BAIK-BAIK teks '(Konsep: ...)' dan '(Interpretasi: ...)' pada setiap Dataset. Gunakan informasi tersebut untuk memahami satuan nilai dengan benar.\n";
        $prompt .= "=== DATA USULAN WARGA (Top 10) ===\n{$dataTeksUsulan}\n\n";
        $prompt .= "=== USULAN SPESIFIK TERKAIT TEMA ===\n{$dataTeksSpesifik}\n\n";
        $prompt .= "=== DATA SEKTORAL (Manual/API/BPS) ===\n{$dataTeksSektoral}\n\n";
        $prompt .= "TUGAS: Buat analisis komprehensif dengan sub-bahasan. Deteksi juga anomali (fenomena tak wajar). Kembalikan HANYA JSON MURNI:\n";
        $prompt .= "{\n";
        $prompt .= "  \"ringkasan_eksekutif\": \"2 paragraf...\",\n";
        $prompt .= "  \"sub_bahasan\": [ {\"judul\": \"...\", \"narasi\": \"...\"} ],\n";
        $prompt .= "  \"rekomendasi\": [\"...\"],\n";
        $prompt .= "  \"catatan_data\": \"...\",\n";
        $prompt .= "  \"anomali\": [ {\"tahun\": \"2024\", \"wilayah\": \"Mantrijeron\", \"fenomena\": \"...\", \"hipotesis\": \"...\", \"rekomendasi_anomali\": \"...\"} ]\n";
        $prompt .= "}";

        try {
            $aiService = app(\App\Services\AiMatchingService::class);
            $res = $aiService->analisisSektoral($prompt);
            $resClean = preg_replace('/```json/i', '', $res);
            $resClean = preg_replace('/```/', '', $resClean);
            $data = json_decode(trim($resClean), true);

            if (!is_array($data) || !isset($data['ringkasan_eksekutif'])) {
                throw new \Exception('Format JSON AI tidak valid.');
            }
            
            $anomali = $data['anomali'] ?? [];
            unset($data['anomali']); // Pisahkan anomali dari hasil utama

            // Kumpulkan info dataset yang dipakai
            $datasetsUsed = $sektoralData->map(fn($ds) => [
                'nama' => $ds->nama,
                'sumber' => $ds->sumber,
                'jumlah_data' => $ds->nilais->count(),
            ])->toArray();
            
            $data['datasets_used'] = $datasetsUsed;

            // Simpan data mentah untuk "Tabel Data Pendukung"
            $data['data_usulan'] = $topKategori->toArray();
            $data['data_sektoral'] = $sektoralData->toArray();

            return ['hasil' => $data, 'anomali' => $anomali];
        } catch (\Throwable $e) {
            \Log::error('Gagal analisis tematik: ' . $e->getMessage());
            $pesan = str_contains($e->getMessage(), 'JSON') 
                ? 'Server AI sedang sibuk (High Demand). Silakan coba 1-2 menit lagi.' 
                : 'Gagal memproses AI: ' . $e->getMessage();
            return ['error' => $pesan];
        }
    }
}