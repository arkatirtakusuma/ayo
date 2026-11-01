<?php

namespace App\Services\Otp;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FonnteOtpSender implements OtpSender
{
    public function send(string $identifier, string $channel, string $kode, string $purpose): bool
    {
        // Jika channel bukan HP (misal NIK), kita tidak kirim via WA
        if ($channel !== 'HP') {
            Log::info("OTP untuk {$identifier} ({$purpose}): {$kode}");
            return true;
        }

        $token = env('FONNTE_TOKEN');
        if (!$token) {
            Log::error('FONNTE_TOKEN belum diatur di .env');
            return false;
        }

        // Fonnte menyarankan format nomor diawali 628...
        $target = preg_replace('/^0/', '62', $identifier);

        $pesan = "*AYO - Aspirasi Yang Otentik*\n\n";
        $pesan .= "Kode OTP Anda adalah: *{$kode}*\n\n";
        $pesan .= "Berlaku selama 5 menit. JANGAN berikan kode ini kepada siapapun.";

        try {
            $response = Http::withHeaders([
                'Authorization' => $token,
            ])->post('https://api.fonnte.com/send', [
                'target' => $target,
                'message' => $pesan,
            ]);

            if ($response->failed()) {
                Log::error('Fonnte Error: ' . $response->body());
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('Fonnte Exception: ' . $e->getMessage());
            return false;
        }
    }

    public function channelName(): string
    {
        return 'WhatsApp';
    }
}