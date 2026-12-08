<?php

namespace App\Jobs;

use App\Models\Usulan;
use App\Models\KonsepKelurahan;
use App\Models\ItemKamusUsulan;
use App\Services\AiMatchingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ReembedDataJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tenantId;
    public $timeout = 3600;

    public function __construct($tenantId)
    {
        $this->tenantId = $tenantId;
    }

    public function handle(AiMatchingService $aiService): void
    {
        $tenant = \App\Models\Tenant::find($this->tenantId);
        if ($tenant) app()->instance('tenant', $tenant);

        $cacheKey = "reembed_progress_{$this->tenantId}";

        // Hitung total data keseluruhan
        $totalKamus = ItemKamusUsulan::where('tenant_id', $this->tenantId)->count();
        $totalUsulan = Usulan::where('tenant_id', $this->tenantId)->count();
        $totalKonsep = KonsepKelurahan::where('tenant_id', $this->tenantId)->count();
        $totalAll = $totalKamus + $totalUsulan + $totalKonsep;

        if ($totalAll == 0) {
            Cache::put($cacheKey, ['status' => 'COMPLETED', 'percentage' => 100, 'message' => 'Tidak ada data untuk di-embed.'], now()->addHours(1));
            return;
        }

        $processed = 0;

        // Helper closure untuk update progress
        $updateProgress = function ($message) use ($cacheKey, &$processed, $totalAll) {
            $percentage = round(($processed / $totalAll) * 100);
            Cache::put($cacheKey, [
                'status' => 'RUNNING', 
                'percentage' => $percentage, 
                'message' => $message . " ({$processed}/{$totalAll} data)"
            ], now()->addHours(2));
        };

        // 1. Kamus Usulan
        if ($totalKamus > 0) {
            ItemKamusUsulan::where('tenant_id', $this->tenantId)->chunk(20, function ($items) use ($aiService, &$processed, $updateProgress) {
                foreach ($items as $item) {
                    try { $aiService->embedItem($item); $processed++; } catch (\Throwable $e) {}
                }
                $updateProgress("Memproses Kamus Usulan...");
            });
        }

        // 2. Usulan Warga
        if ($totalUsulan > 0) {
            Usulan::where('tenant_id', $this->tenantId)->chunk(20, function ($usulans) use ($aiService, &$processed, $updateProgress) {
                foreach ($usulans as $usulan) {
                    try { $aiService->embedUsulan($usulan); $processed++; } catch (\Throwable $e) {}
                }
                $updateProgress("Memproses Usulan Warga...");
            });
        }

        // 3. Konsep Kelurahan
        if ($totalKonsep > 0) {
            KonsepKelurahan::where('tenant_id', $this->tenantId)->chunk(20, function ($konseps) use ($aiService, &$processed, $updateProgress) {
                foreach ($konseps as $konsep) {
                    try { $aiService->generateEmbeddingKonsep($konsep); $processed++; } catch (\Throwable $e) {}
                }
                $updateProgress("Memproses Konsep Kelurahan...");
            });
        }

        // Selesai
        Cache::put($cacheKey, [
            'status' => 'COMPLETED', 
            'percentage' => 100, 
            'message' => "Selesai! Total {$totalAll} data berhasil di-embed ulang."
        ], now()->addHours(2));
    }
}