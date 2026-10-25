<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\NotifikasiService;
use App\Services\SlaService;
use Illuminate\Console\Command;

class CekSlaCommand extends Command
{
    protected $signature = 'ayo:cek-sla {--tenant= : Kode tenant (opsional)}';
    protected $description = 'Pindai SLA, tandai yang lewat, dan kirim notifikasi eskalasi';

    public function handle(SlaService $sla, NotifikasiService $notif): int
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

            $this->info("Tenant: {$tenant->kode_tenant}");

            $hasilSla = $sla->scanLewatSla();

            $this->table(
                ['Metrik SLA', 'Jumlah'],
                [
                    ['Usulan lewat SLA', $hasilSla['usulan_lewati'] ?? 0],
                    ['Penerusan lewat SLA', $hasilSla['penerusan_lewati'] ?? 0],
                ]
            );

            $hasilNotif = $notif->kirimEskalasiSla();

            $this->table(
                ['Metrik Notifikasi', 'Jumlah'],
                [
                    ['H-3 terkirim', $hasilNotif['h_minus_3']],
                    ['H-1 terkirim', $hasilNotif['h_minus_1']],
                    ['Lewat SLA terkirim', $hasilNotif['lewat']],
                ]
            );
        }

        return self::SUCCESS;
    }
}