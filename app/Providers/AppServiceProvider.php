<?php

namespace App\Providers;

use App\Models\Pengaturan;
use App\Services\Otp\OtpSender;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Config;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            \App\Services\Embedding\EmbeddingProvider::class,
            fn () => \App\Services\Embedding\EmbeddingProviderFactory::make(),
        );

        $this->app->bind(OtpSender::class, function () {
            $key = config('otp.default_sender', 'log');
            $class = config("otp.senders.{$key}") ?? \App\Services\Otp\LogOtpSender::class;
            return new $class();
        });
    }
    
    public function boot(): void
    {
        // ✅ DAFTARKAN OBSERVER UNTUK PERTAHANAN OTOMATIS
        \App\Models\Usulan::observe(\App\Observers\UsulanObserver::class);
        
        // ✅ Override config mail dari database (jika ada tenant aktif)
        try {
            if (app()->bound('tenant')) {
                $tenantId = app('tenant')->id;
                $mailConfig = Pengaturan::getMailConfig($tenantId);

                // Hanya override jika ada nilai di DB (tidak kosong)
                if (!empty($mailConfig['mail_host'])) {
                    $overrides = [];
                    foreach ($mailConfig as $key => $value) {
                        if (!empty($value)) {
                            $overrides[$key] = $value;
                        }
                    }

                    // Map key pengaturan ke key config mail
                    if (isset($overrides['mail_host'])) Config::set('mail.mailers.smtp.host', $overrides['mail_host']);
                    if (isset($overrides['mail_port'])) Config::set('mail.mailers.smtp.port', (int) $overrides['mail_port']);
                    if (isset($overrides['mail_username'])) Config::set('mail.mailers.smtp.username', $overrides['mail_username']);
                    if (isset($overrides['mail_password'])) Config::set('mail.mailers.smtp.password', $overrides['mail_password']);
                    if (isset($overrides['mail_encryption'])) Config::set('mail.mailers.smtp.encryption', $overrides['mail_encryption']);
                    if (isset($overrides['mail_from_address'])) Config::set('mail.from.address', $overrides['mail_from_address']);
                    if (isset($overrides['mail_from_name'])) Config::set('mail.from.name', $overrides['mail_from_name']);
                    if (isset($overrides['mail_mailer'])) Config::set('mail.default', $overrides['mail_mailer']);
                }
            }
        } catch (\Throwable $e) {
            // Jangan sampai error di sini membuat aplikasi down
            \Log::warning('Gagal memuat konfigurasi mail dari database: ' . $e->getMessage());
        }
    }
}