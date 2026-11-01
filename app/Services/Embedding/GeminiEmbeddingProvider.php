<?php

namespace App\Services\Embedding;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiEmbeddingProvider implements EmbeddingProvider
{
    public function __construct(
        private string $apiKey,
        private string $baseUrl,
        private string $model = 'gemini-embedding-001',
        private int $dimensions = 768 // AYO menggunakan 768 dimensi
    ) {}

    public function embed(string $text): array
    {
        $response = Http::withToken($this->apiKey)
            ->post(rtrim($this->baseUrl, '/') . '/embeddings', [
                'model' => $this->model,
                'input' => $text,
                // Google mendukung pemotongan dimensi (Matryoshka Representation Learning)
                // Kita minta 768 dimensi agar sesuai dengan skema database AYO.
                'dimensions' => $this->dimensions,
            ]);

        if ($response->failed()) {
            Log::error('Gemini Embedding Error: ' . $response->body());
            throw new \RuntimeException('Gagal mendapatkan embedding dari Gemini.');
        }

        return $response->json('data.0.embedding');
    }

    public function embedBatch(array $texts): array
    {
        $response = Http::withToken($this->apiKey)
            ->post(rtrim($this->baseUrl, '/') . '/embeddings', [
                'model' => $this->model,
                'input' => $texts,
                'dimensions' => $this->dimensions,
            ]);

        if ($response->failed()) {
            Log::error('Gemini Batch Embedding Error: ' . $response->body());
            throw new \RuntimeException('Gagal mendapatkan batch embedding dari Gemini.');
        }

        return collect($response->json('data'))->pluck('embedding')->toArray();
    }

    public function modelName(): string
    {
        return $this->model;
    }

    public function dimensions(): int
    {
        return $this->dimensions;
    }

    public function isAvailable(): bool
    {
        return !empty($this->apiKey);
    }
}