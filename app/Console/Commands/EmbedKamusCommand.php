<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\AiMatchingService;
use Illuminate\Console\Command;

class EmbedKamusCommand extends Command
{
    protected $signature = 'ayo:embed-kamus
                            {tahun : Tahun kamus}
                            {--tenant= : Kode tenant (opsional)}
                            {--reembed : Paksa re-embed semua item}';
    protected $description = 'Generate embedding untuk item kamus';

    public function handle(AiMatchingService $ai): int
    {
        $tahun = (int) $this->argument('tahun');
        $reembed = (bool) $this->option('reembed');

        $tenants = $this->option('tenant')
            ? Tenant::where('kode_tenant', $this->option('tenant'))->get()
            : Tenant::where('aktif', true)->get();

        foreach ($tenants as $tenant) {
            app()->instance('tenant', $tenant);

            $this->info("Tenant {$tenant->kode_tenant} — tahun {$tahun}");
            $this->line("  Model: {$ai->modelName()}");
            $this->line('  Mode: ' . ($reembed ? 're-embed semua' : 'hanya yang perlu'));

            $hasil = $ai->embedSemuaKamus($tahun, $reembed);

            $this->table(
                ['Metrik', 'Jumlah'],
                [
                    ['Total item', $hasil['total']],
                    ['Berhasil', $hasil['berhasil']],
                    ['Gagal', $hasil['gagal']],
                ]
            );

            if (! empty($hasil['errors'])) {
                $this->warn('Item yang gagal:');
                foreach ($hasil['errors'] as $id => $msg) {
                    $this->line("  - id {$id}: {$msg}");
                }
            }
        }

        return self::SUCCESS;
    }
}