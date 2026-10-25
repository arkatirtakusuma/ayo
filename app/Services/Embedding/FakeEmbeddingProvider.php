<?php

namespace App\Services\Embedding;

class FakeEmbeddingProvider implements EmbeddingProvider
{
    public function __construct(
        private int $dimensions = 768,
    ) {}

    public function embed(string $text): array
    {
        $text = mb_strtolower(trim($text));
        $vec = array_fill(0, $this->dimensions, 0.0);

        $len = mb_strlen($text);
        for ($i = 0; $i < $len - 2; $i++) {
            $gram = mb_substr($text, $i, 3);
            $hash = crc32($gram);
            $idx = $hash % $this->dimensions;
            $vec[$idx] += 1.0;
        }

        $norm = sqrt(array_sum(array_map(fn ($v) => $v * $v, $vec)));

        if ($norm > 0) {
            $vec = array_map(fn ($v) => $v / $norm, $vec);
        }

        return $vec;
    }

    public function embedBatch(array $texts): array
    {
        return array_map(fn ($t) => $this->embed($t), $texts);
    }

    public function modelName(): string
    {
        return 'fake-trigram-v1';
    }

    public function dimensions(): int
    {
        return $this->dimensions;
    }

    public function isAvailable(): bool
    {
        return true;
    }
}