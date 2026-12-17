<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;

class AutoMapSektoralJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tenantId;
    public $tahunKamus;
    public $limit;
    public $minScore;
    public $datasetIds;
    public $opdId;
    public $kategoriId;
    public $skipEmbedded;
    public $timeout = 3600;

    public function __construct(
        $tenantId,
        $tahunKamus,
        $limit = null,
        $minScore = 60,
        $datasetIds = null,
        $opdId = null,
        $kategoriId = null,
        $skipEmbedded = false
    ) {
        $this->tenantId = $tenantId;
        $this->tahunKamus = $tahunKamus;
        $this->limit = $limit;
        $this->minScore = $minScore;
        $this->datasetIds = $datasetIds;
        $this->opdId = $opdId;
        $this->kategoriId = $kategoriId;
        $this->skipEmbedded = $skipEmbedded;
    }

    public function handle(): void
    {
        $args = [
            '--tahun' => $this->tahunKamus,
            '--min-score' => $this->minScore,
        ];
        if ($this->limit) $args['--limit'] = $this->limit;
        if ($this->datasetIds) $args['--dataset'] = $this->datasetIds;
        if ($this->opdId) $args['--opd'] = $this->opdId;
        if ($this->kategoriId) $args['--kategori'] = $this->kategoriId;
        if ($this->skipEmbedded) $args['--skip-embedded'] = true;

        Artisan::call('ayo:auto-map-sektoral', $args);
    }
}