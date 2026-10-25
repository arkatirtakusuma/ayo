<?php

namespace App\Services\Embedding;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAIEmbeddingProvider implements EmbeddingProvider
{
    public function __construct(
        private string $apiKey,
        private string $baseUrl,
        private string $model,
        private int $dimensions,
        private int $timeout = 30,
    ) {}

    public function embed(string $text): array
    {
        return $this->embedBatch([$text])[0];
    }

    public function embedBatch(array $texts): array
    {
        $response = Http::timeout($this->timeout)
            ->withToken($this->apiKey)
            ->post("{$this->baseUrl}/embeddings", [
                'model' => $this->model,
                'input' => $texts,
                'dimensions' => $this->dimensions,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException(
                "OpenAI gagal: HTTP {$response->status()} — {$response->body()}"
            );
        }

        $data = $response->json('data');

        if (! is_array($data) || count($data) !== count($texts)) {
            throw new RuntimeException('OpenAI mengembalikan jumlah embedding tidak cocok.');
        }

        // Pastikan urutan tetap sesuai input
        usort($data, fn ($a, $b) => $a['index'] <=> $b['index']);

        $hasil = [];
        foreach ($data as $item) {
            $vec = $item['embedding'];
            if (count($vec) !== $this->dimensions) {
                throw new RuntimeException(
                    "OpenAI mengembalikan dimensi tidak cocok. "
                    . "Diharapkan {$this->dimensions}, dapat " . count($vec)
                );
            }
            $hasil[] = $vec;
        }

        return $hasil;
    }

    public function modelName(): string
    {
        return "openai:{$this->model}";
    }

    public function dimensions(): int
    {
        return $this->dimensions;
    }

    public function isAvailable(): bool
    {
        return ! empty($this->apiKey);
    }
}