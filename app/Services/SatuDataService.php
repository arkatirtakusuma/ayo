<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SatuDataService
{
    protected string $baseUrl;
    protected string $token;
    protected int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim(config('services.satudata.base_url'), '/');
        $this->token = config('services.satudata.proxy_token');
        $this->timeout = config('services.satudata.timeout', 90);
    }

    private function client()
    {
        return Http::withHeaders([
            'ProxyAuthorization' => $this->token,
            'Accept' => 'application/json',
        ])->timeout($this->timeout);
    }

    public function getProdusenData()
    {
        try {
            $response = $this->client()->get("{$this->baseUrl}/produsen-data");
            return $response->successful() ? $response->json() : [];
        } catch (\Throwable $e) {
            Log::error('SatuData getProdusenData error: ' . $e->getMessage());
            return [];
        }
    }

    public function getDataset($produsenDataId)
    {
        try {
            $response = $this->client()->get("{$this->baseUrl}/dataset", [
                'produsen_data_id' => $produsenDataId
            ]);
            return $response->successful() ? $response->json() : [];
        } catch (\Throwable $e) {
            Log::error('SatuData getDataset error: ' . $e->getMessage());
            return [];
        }
    }

    public function getDatasetDetail($datasetId, $tahun = null)
    {
        try {
            $params = ['dataset_id' => $datasetId];
            if ($tahun) $params['tahun'] = $tahun;

            $response = $this->client()->get("{$this->baseUrl}/dataset/detail", $params);
            return $response->successful() ? $response->json() : [];
        } catch (\Throwable $e) {
            Log::error('SatuData getDatasetDetail error: ' . $e->getMessage());
            return [];
        }
    }

    public function normaliseName($string)
    {
        return strtolower(preg_replace('/^(kec\.|kecamatan|kel\.|kelurahan|kampung)\s+/i', '', trim($string ?? '')));
    }
}