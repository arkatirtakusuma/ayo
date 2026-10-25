<?php

return [
    'ttl_minutes' => (int) env('OTP_TTL_MINUTES', 5),
    'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 3),
    'cooldown_seconds' => (int) env('OTP_COOLDOWN_SECONDS', 60),
    'length' => 6,

    'default_sender' => env('OTP_SENDER', 'log'),

    'senders' => [
        'log' => \App\Services\Otp\LogOtpSender::class,
        // 'whatsapp' => \App\Services\Otp\WhatsAppOtpSender::class,
        // 'sms' => \App\Services\Otp\SmsOtpSender::class,
    ],
];