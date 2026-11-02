<?php

namespace App\Console\Commands;

use App\Services\ImportPreviewService;
use Illuminate\Console\Command;

class CleanupOldImports extends Command
{
    protected $signature = 'ayo:cleanup-imports {--minutes=60 : Hapus temp lebih tua dari N menit}';
    protected $description = 'Hapus temp import preview yang sudah kedaluwarsa';

    public function handle(ImportPreviewService $svc): int
    {
        $minutes = (int) $this->option('minutes');
        $deleted = $svc->cleanup($minutes);
        $this->info("Hapus {$deleted} file temp import (> {$minutes} menit).");
        return self::SUCCESS;
    }
}