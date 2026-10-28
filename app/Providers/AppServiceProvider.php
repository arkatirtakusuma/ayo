<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            \App\Services\Embedding\EmbeddingProvider::class,
            fn () => \App\Services\Embedding\EmbeddingProviderFactory::make(),
        );

        $this->app->bind(
            \App\Services\Otp\OtpSender::class,
            function () {
                $key = config('otp.default_sender', 'log');
                $class = config("otp.senders.{$key}") ?? \App\Services\Otp\LogOtpSender::class;
                return new $class();
            },
        );
    }
    
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
