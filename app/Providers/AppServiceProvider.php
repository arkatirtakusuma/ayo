<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\Otp\OtpSender;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            \App\Services\Embedding\EmbeddingProvider::class,
            fn () => \App\Services\Embedding\EmbeddingProviderFactory::make(),
        );

        // CUKUP GUNAKAN BINDING INI SAJA
        $this->app->bind(OtpSender::class, function () {
            $key = config('otp.default_sender', 'log');
            $class = config("otp.senders.{$key}") ?? \App\Services\Otp\LogOtpSender::class;
            return new $class();
        });
    }
    
    public function boot(): void
    {
        //
    }
}