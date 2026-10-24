<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\SlaService;
use Illuminate\Console\Command;

class CekSlaCommand extends Command
{
    protected $signature = 'ayo:cek-sla {--tenant= : Kode tenant (opsional)}';
    protected $description = 'Pindai usulan dan penerusan yang sudah lewat SLA';

    public function handle(SlaService $sla): int
    {
        $tenants = $this->option('tenant')
            ? Tenant::where('kode_tenant', $this->option('tenant'))->get()
            : Tenant::where('aktif', true)->get();

        if ($tenants->isEmpty()) {
            $this->error('Tidak ada tenant aktif.');
            return self::FAILURE;
        }

        foreach ($tenants as $tenant) {
            app()->instance('tenant', $tenant);

            $this->info("Memindai SLA untuk tenant: {$tenant->kode_tenant}");

            $hasil = $sla->scanLewatSla();

            $this->table(
                ['Kategori', 'Jumlah'],
                [
                    ['Usulan lewat SLA', $hasil['usulan_lewati'] ?? $hasil['usulan_lewati'] ?? 0],
                    ['Penerusan lewat SLA', $hasil['penerusan_lewati'] ?? 0],
                    ['Verifikasi perlu tindakan', $hasil['verifikasi_lewati'] ?? 0],
                ]
            );
        }

        return self::SUCCESS;
    }
}