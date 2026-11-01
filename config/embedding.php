<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Provider Default
    |--------------------------------------------------------------------------
    | Nilai yang dipakai jika .env tidak set EMBEDDING_PROVIDER.
    | Pilihan: "fake", "ollama", "openai"
    */

    'default' => env('EMBEDDING_PROVIDER', 'gemini'),

    /*
    |--------------------------------------------------------------------------
    | Dimensi Vektor
    |--------------------------------------------------------------------------
    | HARUS cocok dengan kolom embedding_vector di database.
    | Jika ganti nilai ini, buat migration ulang kolom vector(N).
    */

    'dimensions' => (int) env('EMBEDDING_DIMENSIONS', 768),

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Provider
    |--------------------------------------------------------------------------
    */

    'providers' => [

        'fake' => [
            'driver' => 'fake',
            'model' => 'fake-trigram-v1',
        ],

        'ollama' => [
            'driver' => 'ollama',
            'base_url' => env('OLLAMA_BASE_URL', 'http://localhost:11434'),
            'model' => env('OLLAMA_EMBEDDING_MODEL', 'nomic-embed-text'),
            'timeout' => (int) env('OLLAMA_TIMEOUT', 30),
        ],

        'openai' => [
            'driver' => 'openai',
            'api_key' => env('OPENAI_API_KEY'),
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
            'model' => env('OPENAI_EMBEDDING_MODEL', 'text-embedding-3-small'),
            'timeout' => (int) env('OPENAI_TIMEOUT', 30),
        ],

        'gemini' => [
            'driver' => 'gemini',
            'api_key' => env('GEMINI_API_KEY'),
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai/',
            'model' => 'gemini-embedding-001',
            'timeout' => 30,
        ],
    ],
];