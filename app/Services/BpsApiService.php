<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class BpsApiService
{
    protected string $baseUrl;
    protected int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.bps.base_url'), '/');
        $this->timeout = config('services.bps.timeout', 60);
    }

    private function getApiKey(): string
    {
        // Ambil tenant dari context, fallback ke auth, atau null
        $tenantId = app()->bound('tenant') ? app('tenant')->id : (auth()->check() ? auth()->user()->tenant_id : null);
        return \App\Models\PengaturanUmum::getBpsApiKey($tenantId) ?? '';
    }

    private function client()
    {
        return Http::timeout($this->timeout)->acceptJson();
    }

    /**
     * Normalisasi respons BPS: kembalikan [meta, items].
     * Mendukung format dengan wrapper 'data' maupun tanpa wrapper.
     */
    private function normalisasiRespons(array $json): array
    {
        if (isset($json['data']) && is_array($json['data']) && count($json['data']) >= 2) {
            return [$json['data'][0] ?? [], $json['data'][1] ?? []];
        }
        if (isset($json[0]) && isset($json[1])) {
            return [$json[0] ?? [], $json[1] ?? []];
        }
        return [[], []];
    }

    /**
     * Tarik semua halaman statictable per domain (paginasi via path /page/N).
     */
    private function fetchAllStatictables(string $domainCode, int $maxPages = 20): array
    {
        $baseEndpoint = "{$this->baseUrl}/list/model/statictable/domain/{$domainCode}/key/{$this->apiKey}";

        try {
            $res = $this->client()->get($baseEndpoint);
            if (!$res->successful()) {
                Log::warning('BPS statictable HTTP ' . $res->status());
                return [];
            }
            $json = $res->json();
            if (!is_array($json)) return [];

            [$meta, $items] = $this->normalisasiRespons($json);
            if (empty($items)) return [];

            $allData = $items;
            $totalPages = min((int) ($meta['pages'] ?? 1), $maxPages);

            // Halaman 2..N: gunakan format path (/page/N)
            for ($page = 2; $page <= $totalPages; $page++) {
                $pageUrl = $baseEndpoint . "/page/{$page}";
                $res = $this->client()->get($pageUrl);
                if (!$res->successful()) {
                    Log::warning("BPS statictable page {$page} HTTP " . $res->status());
                    break;
                }
                $jsonPage = $res->json();
                if (!is_array($jsonPage)) break;
                [, $itemsPage] = $this->normalisasiRespons($jsonPage);
                if (empty($itemsPage)) break;
                $allData = array_merge($allData, $itemsPage);
            }

            return $allData;
        } catch (\Throwable $e) {
            Log::error('BPS fetchAllStatictables exception: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Ambil SEMUA tabel statis untuk domain tertentu.
     * Mengembalikan array tabel dengan field: table_id, title, subj, subj_id, excel, updt_date.
     */
    public function getAllStaticTables(string $domainCode): array
    {
        $cacheKey = "bps_statictables_{$domainCode}_v1";
        return Cache::remember($cacheKey, now()->addHours(24), function () use ($domainCode) {
            return $this->fetchAllStatictables($domainCode);
        });
    }

    /**
     * Download file Excel dari URL BPS.
     */
    public function downloadExcel(string $excelUrl): ?string
    {
        try {
            $res = Http::timeout(120)->get($excelUrl);
            if (!$res->successful()) {
                Log::warning('BPS downloadExcel HTTP ' . $res->status());
                return null;
            }
            return $res->body();
        } catch (\Throwable $e) {
            Log::error('BPS downloadExcel exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Mendapatkan daftar ID periode (th) yang valid untuk variabel tertentu.
     */
    public function getPeriods(string $domainCode, string $varId): array
    {
        try {
            $url = "{$this->baseUrl}/list/model/th/domain/{$domainCode}/var/{$varId}/key/{$this->apiKey}";
            $res = $this->client()->get($url);
            if (!$res->successful()) return [];
            
            $json = $res->json();
            
            // Cek Format 1: [meta, items]
            if (isset($json[1]) && is_array($json[1])) {
                return $json[1];
            }
            
            // Cek Format 2: { data: [meta, items] } atau { data: items }
            if (isset($json['data']) && is_array($json['data'])) {
                if (isset($json['data'][1]) && is_array($json['data'][1])) {
                    return $json['data'][1];
                }
                return $json['data'];
            }
            
            return [];
        } catch (\Throwable $e) {
            \Log::error('BPS getPeriods error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Mengambil data Tabel Dinamis BPS dan mem-parsing datacontent menjadi array terstruktur.
     */
    public function getDynamicData(string $domainCode, string $varId, string $thId): array
    {
        try {
            $url = "{$this->baseUrl}/list/model/data/lang/ind/domain/{$domainCode}/var/{$varId}/th/{$thId}/key/{$this->apiKey}";
            $res = $this->client()->get($url);
            
            if (!$res->successful()) {
                \Log::warning('BPS getDynamicData HTTP ' . $res->status());
                return [];
            }
            
            $json = $res->json();
            
            $vervars = $json['vervar'] ?? [];
            $tahunData = $json['tahun'][0] ?? []; 
            $thIdFromApi = $tahunData['val'] ?? $thId;
            $tahunLabel = $tahunData['label'] ?? date('Y');
            $datacontent = $json['datacontent'] ?? [];

            if (empty($vervars) || empty($datacontent)) {
                return [];
            }

            $parsedData = [];
            
            foreach ($vervars as $v) {
                $vervarId = (string)$v['val'];
                $label = $v['label'];
                
                // Format key BPS: {vervar}{var}{turvar}{th}{turtahun}
                // Kita gunakan regex agar aman meskipun ada angka 0 di tengah
                $pattern = "/^" . preg_quote($vervarId, '/') . preg_quote($varId, '/') . "[0-9]+" . preg_quote((string)$thIdFromApi, '/') . "[0-9]+$/";
                
                foreach ($datacontent as $key => $nilai) {
                    if (preg_match($pattern, (string)$key)) {
                        $parsedData[] = [
                            'kategori' => $label,
                            'tahun' => $tahunLabel,
                            'nilai' => (float) $nilai,
                        ];
                        break; // Hentikan pencarian untuk vervar ini jika sudah ketemu
                    }
                }
            }

            return $parsedData;
            
        } catch (\Throwable $e) {
            \Log::error('BPS getDynamicData error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Tarik SEMUA variabel yang tersedia untuk domain tertentu (dengan paginasi).
     */
    public function getAllVariables(string $domainCode): array
    {
        $cacheKey = "bps_variables_{$domainCode}_v1";
        return Cache::remember($cacheKey, now()->addHours(24), function () use ($domainCode) {
            $baseEndpoint = "{$this->baseUrl}/list/model/var/domain/{$domainCode}/key/{$this->apiKey}";
            $allData = [];
            
            // Ambil halaman 1
            $res = $this->client()->get($baseEndpoint);
            if (!$res->successful()) return [];
            
            $json = $res->json();
            [$meta, $items] = $this->normalisasiRespons($json);
            if (empty($items)) return [];
            
            $allData = $items;
            $totalPages = min((int) ($meta['pages'] ?? 1), 20); // Batasi maksimal 20 halaman (200 data)

            // Loop halaman berikutnya
            for ($page = 2; $page <= $totalPages; $page++) {
                $pageUrl = $baseEndpoint . "/page/{$page}";
                $res = $this->client()->get($pageUrl);
                if (!$res->successful()) break;
                
                $jsonPage = $res->json();
                [, $itemsPage] = $this->normalisasiRespons($jsonPage);
                if (empty($itemsPage)) break;
                
                $allData = array_merge($allData, $itemsPage);
            }

            return $allData;
        });
    }
}