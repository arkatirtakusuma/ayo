<?php

namespace App\Services\Embedding;

interface EmbeddingProvider
{
    /**
     * Embed satu teks. Return array float dengan panjang = dimensions().
     */
    public function embed(string $text): array;

    /**
     * Embed banyak teks sekaligus. Return array of array.
     * Default bisa memanggil embed() berulang, tapi provider
     * seperti OpenAI bisa override untuk batch API call.
     */
    public function embedBatch(array $texts): array;

    /**
     * Nama model (untuk tracking di DB).
     */
    public function modelName(): string;

    /**
     * Dimensi vektor yang dihasilkan.
     */
    public function dimensions(): int;

    /**
     * Cek apakah provider siap dipakai (API key ada, server hidup, dll).
     */
    public function isAvailable(): bool;
}