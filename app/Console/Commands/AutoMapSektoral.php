<?php

namespace App\Console\Commands;

use App\Models\SektoralDataset;
use App\Models\KategoriItem;
use App\Models\SektoralKategoriSuggestion;
use App\Models\Wilayah;
use App\Services\AiMatchingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class AutoMapSektoral extends Command
{
    protected $signature = 'ayo:auto-map-sektoral 
                            {--tahun= : Tahun kamus (default: tahun aktif)}
                            {--limit= : Batasi N dataset (untuk testing)}
                            {--min-score=60 : Skor minimum agar disimpan sebagai usulan}
                            {--force : Paksa re-embed semua}
                            {--dataset= : ID dataset spesifik (pisahkan koma: 45,46,47)}
                            {--opd= : ID OPD/produsen data di DB lokal}
                            {--kategori= : ID kategori spesifik (hanya rerank terhadap kategori ini, bypass prefilter)}
                            {--skip-embedded : Skip tahap embedding (hanya rerank, asumsi embedding sudah ada)}';

    protected $description = 'Auto-map dataset sektoral ke kategori usulan via embedding + AI rerank';

    public function handle(AiMatchingService $aiService)
    {
        set_time_limit(0);
        ini_set('memory_limit', '1024M');

        $this->info('=== AUTO-MAP SEKTORAL ===');

        // Resolve tenant
        $sampleKecamatan = Wilayah::withoutGlobalScopes()->where('level', 'KECAMATAN')->first();
        if (!$sampleKecamatan) {
            $this->error('Data Wilayah belum ada.');
            return 1;
        }
        $tenantId = $sampleKecamatan->tenant_id;

        $tenant = \App\Models\Tenant::find($tenantId);
        if ($tenant) {
            app()->instance('tenant', $tenant);
        }

        // Resolve tahun kamus
        $tahunKamus = $this->option('tahun');
        if (!$tahunKamus) {
            $tahunKamus = KategoriItem::where('tenant_id', $tenantId)->where('aktif', true)->max('tahun_kamus');
            if (!$tahunKamus) {
                $tahunKamus = function_exists('tahun_siklus_aktif') ? tahun_siklus_aktif() : date('Y');
            }
        }
        $tahunKamus = (int) $tahunKamus;
        $this->line("Tenant: {$tenantId} | Tahun Kamus: {$tahunKamus}");

        // ===== Parse & validate flags =====
        $datasetIdsOpt = $this->option('dataset');
        $opdIdOpt = $this->option('opd');
        $kategoriIdOpt = $this->option('kategori');
        $skipEmbedded = (bool) $this->option('skip-embedded');

        // Parse --dataset (comma-separated IDs)
        $datasetIds = null;
        if ($datasetIdsOpt) {
            $datasetIds = array_values(array_filter(array_map('intval', explode(',', $datasetIdsOpt))));
            if (empty($datasetIds)) {
                $this->error('Format --dataset tidak valid. Contoh: --dataset=45 atau --dataset=45,46,47');
                return 1;
            }
            $this->line('Mode dataset spesifik: ' . implode(', ', $datasetIds));
        }

        // Validate --opd
        $opdSingle = null;
        if ($opdIdOpt) {
            $opdSingle = \App\Models\SektoralOpd::where('tenant_id', $tenantId)->where('id', (int) $opdIdOpt)->first();
            if (!$opdSingle) {
                $this->error("OPD ID {$opdIdOpt} tidak ditemukan di DB.");
                return 1;
            }
            $this->line("Mode OPD: {$opdSingle->nama}");
        }

        // Validate --kategori
        $kategoriSingle = null;
        if ($kategoriIdOpt) {
            $kategoriSingle = KategoriItem::where('tenant_id', $tenantId)
                ->where('id', (int) $kategoriIdOpt)
                ->where('tahun_kamus', $tahunKamus)
                ->where('aktif', true)
                ->first();
            if (!$kategoriSingle) {
                $this->error("Kategori ID {$kategoriIdOpt} tidak ditemukan (tahun kamus {$tahunKamus}, aktif).");
                return 1;
            }
            $this->line("Mode kategori tunggal: {$kategoriSingle->nama_kategori}");
        }

        if ($skipEmbedded) {
            $this->warn('--skip-embedded: Tahap embedding akan dilewati, hanya rerank yang dijalankan.');
        }

        $limit = $this->option('limit') ? (int) $this->option('limit') : null;
        $minScore = (int) $this->option('min-score');
        $force = (bool) $this->option('force');

        // ===== Build dataset query =====
        $datasetQuery = SektoralDataset::where('tenant_id', $tenantId)
            ->whereNotNull('nama')->where('nama', '!=', '')
            ->orderBy('id');

        if ($datasetIds) {
            $datasetQuery->whereIn('id', $datasetIds);
        }
        if ($opdSingle) {
            $datasetQuery->where('sektoral_opd_id', $opdSingle->id);
        }
        if ($limit) {
            $datasetQuery->limit($limit);
        }

        $datasets = $datasetQuery->get();
        $totalDatasets = $datasets->count();
        $this->info("Dataset: {$totalDatasets}");

        if ($totalDatasets === 0) {
            $this->warn('Tidak ada dataset yang match dengan filter. Selesai.');
            return 0;
        }

        // ===== Cache key =====
        $cacheKey = "automap_progress_{$tenantId}";

        Cache::put($cacheKey, [
            'status' => 'RUNNING',
            'percentage' => 0,
            'message' => $skipEmbedded
                ? "Menyiapkan rerank {$totalDatasets} dataset..."
                : "Menyiapkan embedding {$totalDatasets} dataset...",
        ], now()->addHours(2));

        // ===== Phase 1 & 2: Embed =====
        $embeddedCount = 0;
        $embeddedKat = 0;
        $currentModel = $aiService->modelName();

        if (!$skipEmbedded) {
            // Phase 1: Embed dataset
            $this->line('--- Tahap 1: Embedding Dataset ---');
            foreach ($datasets as $i => $ds) {
                // Cek CANCELLED
                $currentCache = Cache::get($cacheKey);
                if ($currentCache && ($currentCache['status'] ?? null) === 'CANCELLED') {
                    $this->warn('Auto-map dibatalkan oleh pengguna.');
                    Cache::forget($cacheKey);
                    return 0;
                }

                $needsEmbed = $force || empty($ds->getEmbeddingArray()) || $ds->embedding_model !== $currentModel;
                if ($needsEmbed) {
                    try {
                        $aiService->embedSektoralDataset($ds);
                        $embeddedCount++;
                    } catch (\Throwable $e) {
                        $this->warn("  Gagal embed dataset ID {$ds->id}: " . $e->getMessage());
                    }
                }

                $pct = round((($i + 1) / max($totalDatasets, 1)) * 20);
                Cache::put($cacheKey, [
                    'status' => 'RUNNING',
                    'percentage' => $pct,
                    'message' => "Embedding dataset (" . ($i + 1) . "/{$totalDatasets})",
                ], now()->addHours(2));
            }
            $this->info("Embedded: {$embeddedCount} dataset");

            // Phase 2: Embed kategori
            $this->line('--- Tahap 2: Embedding Kategori ---');
            if ($kategoriSingle) {
                $kategoris = collect([$kategoriSingle]);
            } else {
                $kategoris = KategoriItem::where('tenant_id', $tenantId)
                    ->where('tahun_kamus', $tahunKamus)
                    ->where('aktif', true)->get();
            }

            $totalKat = $kategoris->count();
            foreach ($kategoris as $i => $kat) {
                // Cek CANCELLED
                $currentCache = Cache::get($cacheKey);
                if ($currentCache && ($currentCache['status'] ?? null) === 'CANCELLED') {
                    $this->warn('Auto-map dibatalkan oleh pengguna.');
                    Cache::forget($cacheKey);
                    return 0;
                }

                $needsEmbed = $force || empty($kat->getEmbeddingArray()) || $kat->embedding_model !== $currentModel;
                if ($needsEmbed) {
                    try {
                        $aiService->embedKategoriItem($kat);
                        $embeddedKat++;
                    } catch (\Throwable $e) {
                        $this->warn("  Gagal embed kategori ID {$kat->id}: " . $e->getMessage());
                    }
                }

                $pct = 20 + round((($i + 1) / max($totalKat, 1)) * 5);
                Cache::put($cacheKey, [
                    'status' => 'RUNNING',
                    'percentage' => $pct,
                    'message' => "Embedding kategori (" . ($i + 1) . "/{$totalKat})",
                ], now()->addHours(2));
            }
            $this->info("Embedded: {$embeddedKat} kategori");
            $this->line("Kategori aktif: {$totalKat}");
        } else {
            $totalKat = KategoriItem::where('tenant_id', $tenantId)
                ->where('tahun_kamus', $tahunKamus)->where('aktif', true)->count();
            $this->line("Kategori aktif: {$totalKat}");
        }

        // ===== Phase 3: Prefilter + AI rerank =====
        $this->line('--- Tahap 3: Prefilter + AI Rerank ---');
        $totalSuggestions = 0;
        $skippedProcessed = 0;
        $failed = 0;

        foreach ($datasets as $index => $ds) {
            // Cek CANCELLED
            $currentCache = Cache::get($cacheKey);
            if ($currentCache && ($currentCache['status'] ?? null) === 'CANCELLED') {
                $this->warn('Auto-map dibatalkan oleh pengguna.');
                Cache::forget($cacheKey);
                return 0;
            }

            $nomor = $index + 1;

            $pct = 25 + round(($nomor / max($totalDatasets, 1)) * 75);
            Cache::put($cacheKey, [
                'status' => 'RUNNING',
                'percentage' => $pct,
                'message' => "Memproses AI: " . substr($ds->nama, 0, 50) . " ({$nomor}/{$totalDatasets})",
            ], now()->addHours(2));

            $this->line("  [{$nomor}/{$totalDatasets}] {$ds->nama}");

            // Get kandidat
            if ($kategoriSingle) {
                // Single kategori mode: bypass prefilter
                $kandidat = [[
                    'id' => $kategoriSingle->id,
                    'nama_kategori' => $kategoriSingle->nama_kategori,
                    'kode_kategori' => $kategoriSingle->kode_kategori,
                    'similarity' => 1.0,
                ]];
            } else {
                // Normal prefilter
                if ($skipEmbedded && empty($ds->getEmbeddingArray())) {
                    $this->warn("    -> Dataset belum di-embed, prefilter kosong. Jalankan tanpa --skip-embedded.");
                    $failed++;
                    continue;
                }
                $kandidat = $aiService->prefilterKategoriForDataset($ds, $tahunKamus, 5);
            }

            if (empty($kandidat)) {
                $this->warn("    -> Tidak ada kandidat (kategori mungkin belum di-embed).");
                $failed++;
                continue;
            }

            $hasil = $aiService->rerankKategoriForDataset($ds, $kandidat);
            if (empty($hasil)) {
                $this->warn("    -> AI rerank gagal.");
                $failed++;
                continue;
            }

            $saved = 0;
            foreach ($hasil as $item) {
                if ($item['skor'] < $minScore) continue;

                $existing = SektoralKategoriSuggestion::where('tenant_id', $tenantId)
                    ->where('tahun_kamus', $tahunKamus)
                    ->where('id_kategori_item', $item['id_kategori'])
                    ->where('sektoral_dataset_id', $ds->id)
                    ->first();

                if ($existing && in_array($existing->status_approval, ['APPROVED', 'REJECTED'], true)) {
                    $skippedProcessed++;
                    continue;
                }

                SektoralKategoriSuggestion::updateOrCreate(
                    [
                        'tenant_id' => $tenantId,
                        'tahun_kamus' => $tahunKamus,
                        'id_kategori_item' => $item['id_kategori'],
                        'sektoral_dataset_id' => $ds->id,
                    ],
                    [
                        'relevansi' => $item['skor'],
                        'ai_alasan' => $item['alasan'],
                        'status_approval' => 'PENDING',
                    ]
                );
                $saved++;
                $totalSuggestions++;
            }
            $this->line("    -> {$saved} usulan disimpan");
        }

        // Set status COMPLETED
        Cache::put($cacheKey, [
            'status' => 'COMPLETED',
            'percentage' => 100,
            'message' => "Selesai! {$totalSuggestions} usulan tersimpan, {$failed} gagal.",
        ], now()->addHours(2));

        $this->newLine();
        $this->info('=== RINGKASAN ===');
        $this->line("Dataset diproses: {$totalDatasets}");
        $this->line("Embedded dataset: {$embeddedCount} | Embedded kategori: {$embeddedKat}");
        $this->line("Usulan PENDING tersimpan: {$totalSuggestions}");
        $this->line("Skip (sudah APPROVED/REJECTED): {$skippedProcessed}");
        $this->line("Gagal: {$failed}");

        return 0;
    }
}