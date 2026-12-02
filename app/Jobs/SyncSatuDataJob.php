<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;

class SyncSatuDataJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $opdId;

    public function __construct($opdId = 'all')
    {
        $this->opdId = $opdId;
    }

    public function handle(): void
    {
        Artisan::call('ayo:sync-satudata', [
            '--opd' => $this->opdId,
            '--detail' => true,
        ]);
    }
}