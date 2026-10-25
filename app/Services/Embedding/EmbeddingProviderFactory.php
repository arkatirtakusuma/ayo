<?php

namespace App\Services\Embedding;

use InvalidArgumentException;

class EmbeddingProviderFactory
{
    public static function make(?string $providerName = null): EmbeddingProvider
    {
        $providerName ??= config('embedding.default');
        $dimensions = (int) config('embedding.dimensions');

        $config = config("embedding.providers.{$providerName}");

        if (! $config) {
            throw new InvalidArgumentException(
                "Provider embedding '{$providerName}' tidak ada di config/embedding.php."
            );
        }

        return match ($config['driver']) {
            'fake' => new FakeEmbeddingProvider($dimensions),

            'ollama' => new OllamaEmbeddingProvider(
                baseUrl: $config['base_url'],
                model: $config['model'],
                dimensions: $dimensions,
                timeout: $config['timeout'],
            ),

            'openai' => new OpenAIEmbeddingProvider(
                apiKey: $config['api_key'],
                baseUrl: $config['base_url'],
                model: $config['model'],
                dimensions: $dimensions,
                timeout: $config['timeout'],
            ),

            default => throw new InvalidArgumentException(
                "Driver embedding '{$config['driver']}' belum didukung."
            ),
        };
    }
}