<?php

namespace App\Services\Embedding;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OllamaEmbeddingProvider implements EmbeddingProvider
{
    public function __construct(
        private string $baseUrl,
        private string $model,
        private int $dimensions,
        private int $timeout = 30,
    ) {}

    public function embed(string $text): array
    {
        $response = Http::timeout($this->timeout)
            ->post("{$this->baseUrl}/api/embeddings", [
                'model' => $this->model,
                'prompt' => $text,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException(
                "Ollama gagal: HTTP {$response->status()} — {$response->body()}"
            );
        }

        $vec = $response->json('embedding');

        if (! is_array($vec) || count($vec) !== $this->dimensions) {
            throw new RuntimeException(
                "Ollama mengembalikan vektor dengan dimensi tidak cocok. "
                . "Diharapkan {$this->dimensions}, dapat " . count($vec ?? [])
            );
        }

        return $vec;
    }

    public function embedBatch(array $texts): array
    {
        // Ollama tidak punya batch API resmi; loop saja.
        return array_map(fn ($t) => $this->embed($t), $texts);
    }

    public function modelName(): string
    {
        return "ollama:{$this->model}";
    }

    public function dimensions(): int
    {
        return $this->dimensions;
    }

    public function isAvailable(): bool
    {
        try {
            $response = Http::timeout(3)->get("{$this->baseUrl}/api/tags");
            return $response->successful();
        } catch (\Throwable) {
            return false;
        }
    }
}