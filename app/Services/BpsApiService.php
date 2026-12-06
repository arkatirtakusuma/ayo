<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class BpsApiService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.bps.base_url'), '/');
        $this->apiKey = config('services.bps.api_key');
        $this->timeout = config('services.bps.timeout', 60);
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
}