<?php

namespace App\Console\Commands;

use App\Models\SektoralOpd;
use App\Models\SektoralDataset;
use App\Models\SektoralNilai;
use App\Models\SektoralSyncLog;
use App\Models\Wilayah;
use App\Services\SatuDataService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SyncSatuData extends Command
{
    protected $signature = 'ayo:sync-satudata 
                            {--opd=all : ID OPD atau "all"} 
                            {--detail : Tarik detail dataset}
                            {--dry-run : Simulasi tanpa simpan}';

    protected $description = 'Sinkronisasi data dari Satu Data Jogja';

    public function handle(SatuDataService $service)
    {
        // Pastikan CLI tidak dibatasi waktu
        set_time_limit(0);
        ini_set('memory_limit', '1024M');
        
        $this->info('Memulai Sinkronisasi Satu Data Jogja...');

        $opdOption = $this->option('opd');
        $withDetail = $this->option('detail');
        $isDryRun = $this->option('dry-run');

        $sampleKecamatan = Wilayah::withoutGlobalScopes()->where('level', 'KECAMATAN')->first();
        if (!$sampleKecamatan) {
            $this->error('Data Wilayah belum ada. Tidak bisa resolve tenant.');
            return 1;
        }
        $tenantId = $sampleKecamatan->tenant_id;

        $cacheKey = "sync_progress_{$tenantId}";
        $startTime = now();

        // Deteksi single OPD (untuk alert yang akurat di UI)
        $isSingleOpd = false;
        $singleOpdLocalId = null;
        if ($opdOption !== 'all') {
            $opdIdsArr = explode(',', $opdOption);
            if (count($opdIdsArr) === 1) {
                $isSingleOpd = true;
                $singleOpdLocalId = (int) trim($opdIdsArr[0]);
            }
        }

        $log = SektoralSyncLog::create([
            'tenant_id' => $tenantId,
            'satudata_opd_id' => $isSingleOpd ? $singleOpdLocalId : null,
            'action' => 'SYNC_MANUAL',
            'status' => 'PROCESSING',
            'pesan' => 'Memulai proses sinkronisasi...',
        ]);

        try {
            $opdQuery = SektoralOpd::where('tenant_id', $tenantId);

            if ($opdOption === 'all') {
                $opdQuery->where('is_prioritas', true);
            } else {
                $opdIds = explode(',', $opdOption);
                $opdQuery->whereIn('id', $opdIds);
            }

            $opds = $opdQuery->get();
            $totalOpds = $opds->count();

            if ($totalOpds === 0) {
                $this->warn('Tidak ada OPD prioritas untuk disinkronkan.');
                $log->update([
                    'status' => 'SUCCESS',
                    'pesan' => 'Tidak ada OPD prioritas.',
                    'selesai_pada' => now(),
                ]);
                return 0;
            }

            // ============================================================
            // DRY RUN: Preview daftar dataset per OPD (tanpa menyimpan)
            // ============================================================
            if ($isDryRun) {
                $this->info('Mode DRY-RUN: menampilkan daftar dataset, tidak menyimpan.');
                foreach ($opds as $opd) {
                    $datasetsApi = $service->getDataset($opd->id_api_satudata ?? $opd->id);
                    $datasets = $datasetsApi['data'] ?? $datasetsApi ?? [];
                    $this->line("  OPD: {$opd->nama} — " . count($datasets) . " dataset");
                }
                $log->update([
                    'status' => 'SUCCESS',
                    'pesan' => 'Dry-run selesai (tidak ada perubahan).',
                    'selesai_pada' => now(),
                ]);
                return 0;
            }

            $totalDataset = 0;
            $totalNilai = 0;
            $totalNilaiDilewati = 0;

            // ============================================================
            // PRE-SCAN: Ambil daftar dataset semua OPD dulu
            // untuk tahu total → progress bar akurat per dataset
            // ============================================================
            Cache::put($cacheKey, [
                'status' => 'RUNNING',
                'percentage' => 0,
                'message' => "Memindai daftar dataset dari {$totalOpds} produsen data..."
            ], now()->addHours(2));

            $datasetsPerOpd = [];
            $totalDatasetsAll = 0;

            foreach ($opds as $opd) {
                // Cek cancel
                $currentCache = Cache::get($cacheKey);
                if ($currentCache && $currentCache['status'] === 'CANCELLED') {
                    $this->warn('Sinkronisasi dibatalkan oleh pengguna.');
                    $log->update([
                        'status' => 'CANCELLED',
                        'pesan' => 'Dibatalkan oleh pengguna.',
                        'selesai_pada' => now(),
                    ]);
                    return 0;
                }

                $datasetsApi = $service->getDataset($opd->id_api_satudata ?? $opd->id);
                $datasets = $datasetsApi['data'] ?? $datasetsApi ?? [];
                $datasetsPerOpd[$opd->id] = $datasets;
                $totalDatasetsAll += count($datasets);
            }

            $this->info("Total dataset ditemukan: {$totalDatasetsAll}");

            // ============================================================
            // PROSES: Loop OPD → dataset, progress per dataset
            // ============================================================
            $processedDatasets = 0;

            foreach ($opds as $opd) {
                // Cek cancel
                $currentCache = Cache::get($cacheKey);
                if ($currentCache && $currentCache['status'] === 'CANCELLED') {
                    $this->warn('Sinkronisasi dibatalkan oleh pengguna.');
                    $log->update([
                        'status' => 'CANCELLED',
                        'pesan' => 'Dibatalkan oleh pengguna.',
                        'selesai_pada' => now(),
                    ]);
                    return 0;
                }

                $this->info("Menarik data OPD: {$opd->nama}");

                $datasets = $datasetsPerOpd[$opd->id] ?? [];

                if (empty($datasets)) {
                    $this->warn("  -> Tidak ada dataset ditemukan.");
                    $opd->update(['diambil_pada' => now()]);
                    continue;
                }

                foreach ($datasets as $ds) {
                    // Cek cancel
                    $currentCache = Cache::get($cacheKey);
                    if ($currentCache && $currentCache['status'] === 'CANCELLED') {
                        $this->warn('Sinkronisasi dibatalkan oleh pengguna saat memproses dataset.');
                        $log->update([
                            'status' => 'CANCELLED',
                            'pesan' => 'Dibatalkan oleh pengguna.',
                            'selesai_pada' => now(),
                        ]);
                        return 0;
                    }

                    // ========================================================
                    // UPDATE PROGRESS per dataset (sebelum proses)
                    // ========================================================
                    $nomorUrut = $processedDatasets + 1;
                    $persen = $totalDatasetsAll > 0 ? round(($processedDatasets / $totalDatasetsAll) * 100) : 0;
                    $namaDataset = $ds['nama'] ?? $ds['name'] ?? 'Tanpa Nama';
                    Cache::put($cacheKey, [
                        'status' => 'RUNNING',
                        'percentage' => $persen,
                        'message' => "Memproses: Produsen Data: {$opd->nama} | Dataset: {$namaDataset} ({$nomorUrut}/{$totalDatasetsAll})"
                    ], now()->addHours(2));

                    // Dataset: hanya menyentuh baris dengan id_api_satudata = $ds['id'] (non-null).
                    $dataset = SektoralDataset::updateOrCreate(
                        ['tenant_id' => $tenantId, 'id_api_satudata' => $ds['id']],
                        [
                            'sektoral_opd_id' => $opd->id,
                            'nama' => $ds['nama'] ?? $ds['name'] ?? 'Tanpa Nama',
                            'definisi' => $ds['definisi'] ?? $ds['definition'] ?? null,
                            'satuan' => $ds['satuan'] ?? $ds['unit'] ?? null,
                            'sumber' => 'API',
                        ]
                    );
                    $totalDataset++;

                    if ($withDetail) {
                        $this->line("  -> Menarik detail: {$dataset->nama}");
                        $detailApi = $service->getDatasetDetail($dataset->id_api_satudata);

                        if (!empty($detailApi)) {
                            $detail = $detailApi['data'] ?? $detailApi;

                            // ===========================================
                            // BAGIAN 1: year_values UTAMA (tingkat dataset)
                            // Skip null — jangan tulis 0 jika API kosong.
                            // ===========================================
                            $yearValuesUtama = $detail['year_values'] ?? [];
                            foreach ($yearValuesUtama as $yv) {
                                $tahunNilai = $yv['tahun'] ?? null;
                                if (!$tahunNilai) continue;

                                $nilaiBaru = $yv['nilai_numerik'] ?? null;
                                if ($nilaiBaru === null && !empty($yv['nilai_teks'])) {
                                    $teks = str_replace(['.', ' '], '', (string) $yv['nilai_teks']);
                                    $teks = str_replace(',', '.', $teks);
                                    if (is_numeric($teks)) $nilaiBaru = (float) $teks;
                                }
                                if ($nilaiBaru === null) continue;

                                $kategori = null;

                                $adaManual = SektoralNilai::where('sektoral_dataset_id', $dataset->id)
                                    ->where('tahun', $tahunNilai)
                                    ->where('kategori', $kategori)
                                    ->whereNull('id_wilayah')
                                    ->where('sumber_data', 'MANUAL')
                                    ->exists();

                                $apiRow = SektoralNilai::where('sektoral_dataset_id', $dataset->id)
                                    ->where('tahun', $tahunNilai)
                                    ->where('kategori', $kategori)
                                    ->whereNull('id_wilayah')
                                    ->where('sumber_data', 'API')
                                    ->first();

                                if ($adaManual) {
                                    if ($apiRow) {
                                        $apiRow->update(['nilai' => $nilaiBaru]);
                                    } else {
                                        SektoralNilai::create([
                                            'sektoral_dataset_id' => $dataset->id,
                                            'tahun' => $tahunNilai,
                                            'kategori' => $kategori,
                                            'nilai' => $nilaiBaru,
                                            'id_wilayah' => null,
                                            'sumber_data' => 'API',
                                            'di_override_at' => now(),
                                        ]);
                                    }
                                    $totalNilaiDilewati++;
                                } else {
                                    if ($apiRow) {
                                        $apiRow->update(['nilai' => $nilaiBaru, 'di_override_at' => null]);
                                    } else {
                                        SektoralNilai::create([
                                            'sektoral_dataset_id' => $dataset->id,
                                            'tahun' => $tahunNilai,
                                            'kategori' => $kategori,
                                            'nilai' => $nilaiBaru,
                                            'id_wilayah' => null,
                                            'sumber_data' => 'API',
                                        ]);
                                    }
                                    $totalNilai++;
                                }
                            }

                            // ===========================================
                            // BAGIAN 2: indikator[] — Sub-variabel dari API
                            // ===========================================
                            $indikators = $detail['indikator'] ?? [];
                            foreach ($indikators as $ind) {
                                $kategori = $ind['nama'] ?? null;
                                if (!$kategori) continue;

                                $subYearValues = $ind['year_values'] ?? [];
                                foreach ($subYearValues as $yv) {
                                    $tahunNilai = $yv['tahun'] ?? null;
                                    if (!$tahunNilai) continue;

                                    $nilaiBaru = $yv['nilai_numerik'] ?? null;
                                    if ($nilaiBaru === null && !empty($yv['nilai_teks'])) {
                                        $teks = str_replace(['.', ' '], '', (string) $yv['nilai_teks']);
                                        $teks = str_replace(',', '.', $teks);
                                        if (is_numeric($teks)) $nilaiBaru = (float) $teks;
                                    }
                                    if ($nilaiBaru === null) continue;

                                    $adaManual = SektoralNilai::where('sektoral_dataset_id', $dataset->id)
                                        ->where('tahun', $tahunNilai)
                                        ->where('kategori', $kategori)
                                        ->whereNull('id_wilayah')
                                        ->where('sumber_data', 'MANUAL')
                                        ->exists();

                                    $apiRow = SektoralNilai::where('sektoral_dataset_id', $dataset->id)
                                        ->where('tahun', $tahunNilai)
                                        ->where('kategori', $kategori)
                                        ->whereNull('id_wilayah')
                                        ->where('sumber_data', 'API')
                                        ->first();

                                    if ($adaManual) {
                                        if ($apiRow) {
                                            $apiRow->update(['nilai' => $nilaiBaru]);
                                        } else {
                                            SektoralNilai::create([
                                                'sektoral_dataset_id' => $dataset->id,
                                                'tahun' => $tahunNilai,
                                                'kategori' => $kategori,
                                                'nilai' => $nilaiBaru,
                                                'id_wilayah' => null,
                                                'sumber_data' => 'API',
                                                'di_override_at' => now(),
                                            ]);
                                        }
                                        $totalNilaiDilewati++;
                                    } else {
                                        if ($apiRow) {
                                            $apiRow->update(['nilai' => $nilaiBaru, 'di_override_at' => null]);
                                        } else {
                                            SektoralNilai::create([
                                                'sektoral_dataset_id' => $dataset->id,
                                                'tahun' => $tahunNilai,
                                                'kategori' => $kategori,
                                                'nilai' => $nilaiBaru,
                                                'id_wilayah' => null,
                                                'sumber_data' => 'API',
                                            ]);
                                        }
                                        $totalNilai++;
                                    }
                                }
                            }
                        }
                    }

                    // Increment counter setelah dataset selesai
                    $processedDatasets++;
                }

                $opd->update(['diambil_pada' => now()]);
            }

            // Bangun pesan yang informatif (dengan nama OPD + waktu)
            if ($isSingleOpd && $singleOpdLocalId) {
                $opdSingle = SektoralOpd::find($singleOpdLocalId);
                $namaOpd = $opdSingle->nama ?? 'OPD';
                $ringkasanCache = "Berhasil menarik data dari {$namaOpd}. Dataset: {$totalDataset}, Nilai: {$totalNilai}. Pukul " . now()->format('H:i') . " WIB";
            } else {
                $ringkasanCache = "Berhasil sync semua prioritas. Dataset: {$totalDataset}, Nilai: {$totalNilai}. Pukul " . now()->format('H:i') . " WIB";
            }

            Cache::put($cacheKey, [
                'status' => 'COMPLETED',
                'percentage' => 100,
                'message' => $ringkasanCache
            ], now()->addHours(2));

            $ringkasan = "Berhasil. Dataset: {$totalDataset}, "
                . "Nilai ditulis: {$totalNilai}, Nilai manual dilewati: {$totalNilaiDilewati}";

            $log->update([
                'status' => 'SUCCESS',
                'pesan' => $ringkasan,
                'selesai_pada' => now(),
                'durasi_ms' => (int) $startTime->diffInMilliseconds(now()),
            ]);

            $this->info("Selesai! {$ringkasan}");
        } catch (\Throwable $e) {
            Cache::put($cacheKey, ['status' => 'FAILED', 'percentage' => 0, 'message' => $e->getMessage()], now()->addHours(2));

            $log->update([
                'status' => 'FAILED',
                'pesan' => $e->getMessage(),
                'selesai_pada' => now(),
                'durasi_ms' => (int) $startTime->diffInMilliseconds(now()),
            ]);
            $this->error('Gagal: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }
}