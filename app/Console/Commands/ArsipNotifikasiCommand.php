<?php

namespace App\Console\Commands;

use App\Models\Notifikasi;
use App\Models\Tenant;
use Illuminate\Console\Command;

class ArsipNotifikasiCommand extends Command
{
    protected $signature = 'ayo:arsip-notifikasi {--days=90 : Hari sebelum notifikasi diarsip}';
    protected $description = 'Arsipkan notifikasi yang sudah lebih dari N hari (default 90)';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $batas = now()->subDays($days);

        $tenants = Tenant::where('aktif', true)->get();

        foreach ($tenants as $tenant) {
            app()->instance('tenant', $tenant);

            $count = Notifikasi::whereNull('archived_at')
                ->where('terkirim_pada', '<', $batas)
                ->update(['archived_at' => now()]);

            $this->info("Tenant {$tenant->kode_tenant}: {$count} notifikasi diarsipkan (>{$days} hari).");
        }

        return self::SUCCESS;
    }
}