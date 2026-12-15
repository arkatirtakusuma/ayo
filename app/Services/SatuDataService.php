<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SatuDataService
{
    protected string $baseUrl;
    protected int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.satudata.base_url'), '/');
        $this->timeout = config('services.satudata.timeout', 90);
    }

    private function getToken(): string
    {
        $tenantId = app()->bound('tenant') ? app('tenant')->id : (auth()->check() ? auth()->user()->tenant_id : null);
        return \App\Models\PengaturanUmum::getSatuDataToken($tenantId) ?? '';
    }

    private function client()
    {
        return Http::withHeaders([
            'ProxyAuthorization' => $this->getToken(),
            'Accept' => 'application/json',
        ])
            ->connectTimeout(30)   // ← Naikkan dari 20 ke 30 detik
            ->timeout(120);
    }

    /**
     * Helper: GET dengan retry otomatis. Return [] jika gagal total.
     */
    private function getWithRetry(string $url, array $params = [], int $maxRetries = 3): array
    {
        $attempt = 0;
        while ($attempt < $maxRetries) {
            $attempt++;
            try {
                $response = $this->client()->get($url, $params);

                if ($response->successful() && !$response->json('errors')) {
                    return $response->json() ?? [];
                }

                // 400/500 - tidak retry karena kemungkinan parameter salah
                Log::warning("SatuData attempt {$attempt} for {$url}: HTTP " . $response->status() . " body: " . substr($response->body(), 0, 200));
                return []; // kembalikan kosong langsung, jangan retry
            } catch (\Throwable $e) {
                Log::warning("SatuData attempt {$attempt} for {$url}: " . $e->getMessage());
                if ($attempt >= $maxRetries) {
                    return []; // habis retry, berhenti
                }
                sleep(2 * $attempt); // 2s, 4s sebelum retry
            }
        }
        return [];
    }

    public function getProdusenData()
    {
        return $this->getWithRetry("{$this->baseUrl}/produsen-data");
    }

    public function getDataset($produsenDataId)
    {
        return $this->getWithRetry("{$this->baseUrl}/dataset", [
            'produsen_data_id' => $produsenDataId,
        ]);
    }

    public function getDatasetDetail($datasetId, $tahun = null)
    {
        // Coba 1: parameter 'dataset_id'
        $params = ['dataset_id' => $datasetId];
        if ($tahun) $params['tahun'] = $tahun;
        $res1 = $this->getWithRetry("{$this->baseUrl}/dataset/detail", $params);
        if (!empty($res1)) return $res1;

        // Coba 2: parameter 'id' (fallback untuk beberapa dataset)
        $params = ['id' => $datasetId];
        if ($tahun) $params['tahun'] = $tahun;
        $res2 = $this->getWithRetry("{$this->baseUrl}/dataset/detail", $params);
        return $res2;
    }

    public function normaliseName($string)
    {
        return strtolower(preg_replace('/^(kec\.|kecamatan|kel\.|kelurahan|kampung)\s+/i', '', trim($string ?? '')));
    }
}