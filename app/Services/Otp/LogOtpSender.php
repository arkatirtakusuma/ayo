<?php

namespace App\Services\Otp;

use Illuminate\Support\Facades\Log;

class LogOtpSender implements OtpSender
{
    public function send(string $identifier, string $channel, string $code, string $purpose): bool
    {
        Log::info('[OTP] Kode dikirim', [
            'identifier' => $this->mask($identifier),
            'channel' => $channel,
            'purpose' => $purpose,
            'code' => $code,
            'note' => 'Hanya untuk development. Di produksi, gunakan WhatsApp/SMS gateway.',
        ]);

        return true;
    }

    public function channelName(): string
    {
        return 'log';
    }

    private function mask(string $identifier): string
    {
        if (strlen($identifier) <= 4) {
            return '***';
        }

        return substr($identifier, 0, 4) . str_repeat('*', strlen($identifier) - 6) . substr($identifier, -2);
    }
}