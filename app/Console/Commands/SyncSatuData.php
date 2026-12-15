<?php

namespace App\Console\Commands;

use App\Models\SektoralOpd;
use App\Models\SektoralDataset;
use App\Models\SektoralNilai;
use App\Models\SektoralIndikator;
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

        $log = SektoralSyncLog::create([
            'tenant_id' => $tenantId,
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

            $totalDataset = 0;
            $totalNilai = 0;
            $totalNilaiDilewati = 0;
            $totalIndikator = 0;
            $totalIndikatorDilewati = 0;

            foreach ($opds as $index => $opd) {
                $currentCache = Cache::get($cacheKey);
                if ($currentCache && $currentCache['status'] === 'CANCELLED') {
                    $this->warn('Sinkronisasi dibatalkan oleh pengguna.');
                    $log->update([
                        'status' => 'CANCELLED',
                        'pesan' => 'Dibatalkan oleh pengguna.',
                        'selesai_pada' => now(),
                    ]);
                    Cache::forget($cacheKey);
                    return 0;
                }

                $persen = $totalOpds > 0 ? round(($index / $totalOpds) * 100) : 0;
                
                Cache::put($cacheKey, [
                    'status' => 'RUNNING', 
                    'percentage' => $persen, 
                    'message' => "Memproses SKPD: {$opd->nama} ({$persen}%)"
                ], now()->addHours(2));

                $this->info("Menarik data OPD: {$opd->nama}");
                if ($isDryRun) continue;

                $datasetsApi = $service->getDataset($opd->id_api_satudata ?? $opd->id);

                if (empty($datasetsApi)) {
                    $this->warn("  -> Tidak ada dataset ditemukan.");
                    $opd->update(['diambil_pada' => now()]); 
                    continue;
                }

                $datasets = $datasetsApi['data'] ?? $datasetsApi;

                foreach ($datasets as $ds) {
                    $currentCache = Cache::get($cacheKey);
                    if ($currentCache && $currentCache['status'] === 'CANCELLED') {
                        $this->warn('Sinkronisasi dibatalkan oleh pengguna saat memproses dataset.');
                        $log->update([
                            'status' => 'CANCELLED',
                            'pesan' => 'Dibatalkan oleh pengguna.',
                            'selesai_pada' => now(),
                        ]);
                        Cache::forget($cacheKey);
                        return 0;
                    }

                    // Dataset: hanya menyentuh baris dengan id_api_satudata = $ds['id'] (non-null).
                    // Dataset LOKAL punya id_api_satudata = NULL, jadi tidak akan match → aman.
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

                        if (empty($detailApi)) continue;

                        $detail = $detailApi['data'] ?? $detailApi;

                        // ===========================================================
                        // BAGIAN 1: year_values UTAMA (tingkat dataset)
                        // Skip null — jangan tulis 0 jika API kosong.
                        // ===========================================================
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
                            if ($nilaiBaru === null) continue; // skip null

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

                        // ===========================================================
                        // BAGIAN 2: indikator[] — sub-variabel dari API
                        // Setiap indikator punya nama, satuan, year_values.
                        // Simpan ke sektoral_nilai dengan kategori = nama indikator.
                        // ===========================================================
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
                
                $opd->update(['diambil_pada' => now()]);
            }

            Cache::put($cacheKey, ['status' => 'COMPLETED', 'percentage' => 100, 'message' => 'Sinkronisasi Selesai.'], now()->addHours(2));

            $ringkasan = "Berhasil. Dataset: {$totalDataset}, "
                . "Nilai ditulis: {$totalNilai}, Nilai manual dilewati: {$totalNilaiDilewati}, "
                . "Indikator ditulis: {$totalIndikator}, Indikator manual dilewati: {$totalIndikatorDilewati}";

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