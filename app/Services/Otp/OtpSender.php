<?php

namespace App\Services\Otp;

interface OtpSender
{
    /**
     * Kirim kode OTP ke identifier (NIK atau no HP).
     * Return true jika berhasil dikirim.
     */
    public function send(string $identifier, string $channel, string $code, string $purpose): bool;

    /**
     * Nama channel untuk log/audit (mis. "log", "whatsapp", "sms").
     */
    public function channelName(): string;
}