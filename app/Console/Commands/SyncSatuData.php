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
                // OPSI A: --opd=all = hanya OPD prioritas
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

            foreach ($opds as $index => $opd) {
                // Cek apakah dibatalkan oleh user (Pengecekan per OPD)
                $currentCache = Cache::get($cacheKey);
                if ($currentCache && $currentCache['status'] === 'CANCELLED') {
                    $this->warn('Sinkronisasi dibatalkan oleh pengguna.');
                    $log->update([
                        'status' => 'CANCELLED',
                        'pesan' => 'Dibatalkan oleh pengguna.',
                        'selesai_pada' => now(),
                    ]);
                    Cache::forget($cacheKey); // Hapus memori agar UI kembali normal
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
                    // Cek apakah dibatalkan oleh user (Pengecekan per Dataset agar responsif)
                    $currentCache = Cache::get($cacheKey);
                    if ($currentCache && $currentCache['status'] === 'CANCELLED') {
                        $this->warn('Sinkronisasi dibatalkan oleh pengguna saat memproses dataset.');
                        $log->update([
                            'status' => 'CANCELLED',
                            'pesan' => 'Dibatalkan oleh pengguna.',
                            'selesai_pada' => now(),
                        ]);
                        Cache::forget($cacheKey); // Hapus memori agar UI kembali normal
                        return 0;
                    }

                    $dataset = SektoralDataset::updateOrCreate(
                        ['tenant_id' => $tenantId, 'id_api_satudata' => $ds['id']],
                        [
                            'sektoral_opd_id' => $opd->id,
                            'nama' => $ds['nama'] ?? $ds['name'] ?? 'Tanpa Nama',
                            'definisi' => $ds['definisi'] ?? $ds['definition'] ?? null,
                            'satuan' => $ds['satuan'] ?? $ds['unit'] ?? null,
                        ]
                    );
                    $totalDataset++;

                    if ($withDetail) {
                        $this->line("  -> Menarik detail: {$dataset->nama}");
                        $detailApi = $service->getDatasetDetail($dataset->id_api_satudata);

                        if (empty($detailApi)) continue;

                        $detail = $detailApi['data'] ?? $detailApi;
                        $yearValues = $detail['year_values'] ?? $detail['nilai'] ?? [];
                        foreach ($yearValues as $yv) {
                            $tahunNilai = $yv['tahun'] ?? $yv['year'] ?? null;
                            if (!$tahunNilai) continue;

                            SektoralNilai::updateOrCreate(
                                ['sektoral_dataset_id' => $dataset->id, 'tahun' => $tahunNilai],
                                ['nilai' => $yv['nilai_numerik'] ?? $yv['value'] ?? 0]
                            );
                            $totalNilai++;
                        }

                        $indikators = $detail['indikator'] ?? [];
                        foreach ($indikators as $ind) {
                            $namaWilayah = $service->normaliseName($ind['wilayah'] ?? $ind['nama_wilayah'] ?? '');
                            if (empty($namaWilayah)) continue;

                            $wilayah = Wilayah::withoutGlobalScopes()
                                ->where('tenant_id', $tenantId)
                                ->where('level', 'KECAMATAN')
                                ->where('nama', 'ilike', $namaWilayah)
                                ->first();

                            if ($wilayah) {
                                SektoralIndikator::updateOrCreate(
                                    [
                                        'sektoral_dataset_id' => $dataset->id,
                                        'id_wilayah' => $wilayah->id,
                                        'tahun' => $detail['tahun'] ?? date('Y'),
                                    ],
                                    ['nilai' => $ind['nilai'] ?? $ind['value'] ?? 0]
                                );
                            }
                        }
                    }
                }
                
                // Tandai SKPD ini sudah selesai disinkronisasi
                $opd->update(['diambil_pada' => now()]);
            }

            Cache::put($cacheKey, ['status' => 'COMPLETED', 'percentage' => 100, 'message' => 'Sinkronisasi Selesai.'], now()->addHours(2));

            $log->update([
                'status' => 'SUCCESS',
                'pesan' => "Berhasil. Dataset: {$totalDataset}, Nilai: {$totalNilai}",
                'selesai_pada' => now(),
                'durasi_ms' => (int) $startTime->diffInMilliseconds(now()),
            ]);

            $this->info("Selesai! Total Dataset: {$totalDataset}, Total Nilai: {$totalNilai}");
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