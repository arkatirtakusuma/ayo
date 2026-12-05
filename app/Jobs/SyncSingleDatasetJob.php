<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;

class SyncSingleDatasetJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $datasetId;

    public function __construct($datasetId)
    {
        $this->datasetId = $datasetId;
    }

    public function handle(): void
    {
        Artisan::call('ayo:sync-dataset', [
            'id' => $this->datasetId,
        ]);
    }
}