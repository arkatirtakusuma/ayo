<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GeminiChatService
{
    private string $apiKey;
    private string $baseUrl;
    private string $model;

    public function __construct()
    {
        $this->apiKey = config('services.gemini.api_key');
        $this->baseUrl = config('services.gemini.base_url');
        $this->model = config('services.gemini.chat_model');
    }

    public function rekomendasikanKamus(string $teksWarga, array $daftarKamus): ?array
    {
        $systemPrompt = "Anda adalah asisten perencanaan pembangunan. Tugas Anda adalah mencocokkan keluhan warga dengan daftar Kamus Usulan yang tersedia. Pilih 1 item yang paling relevan. Jawab HANYA dengan format JSON: {\"id_kamus\": <id>, \"alasan\": \"<alasan>\"}.";

        $userPrompt = "Keluhan Warga: \"{$teksWarga}\"\n\nDaftar Kamus Usulan:\n";
        foreach ($daftarKamus as $kamus) {
            $userPrompt .= "- ID: {$kamus['id']} | Nama: {$kamus['nama_item']} | Kategori: {$kamus['kategori']}\n";
        }

        $response = Http::withToken($this->apiKey)
            ->post(rtrim($this->baseUrl, '/') . '/chat/completions', [
                'model' => $this->model,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt],
                ],
                'response_format' => ['type' => 'json_object'],
                'temperature' => 0.1,
            ]);

        if ($response->failed()) {
            return null;
        }

        return json_decode($response->json('choices.0.message.content'), true);
    }
}