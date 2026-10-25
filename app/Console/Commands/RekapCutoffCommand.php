<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\RekapService;
use Illuminate\Console\Command;

class RekapCutoffCommand extends Command
{
    protected $signature = 'ayo:rekap-cutoff
                            {tahun : Tahun siklus}
                            {--tenant= : Kode tenant}';
    protected $description = 'Sinkronisasi & bekukan Rekap Kota pada tanggal cut-off';

    public function handle(RekapService $rekap): int
    {
        $tahun = (int) $this->argument('tahun');

        $tenants = $this->option('tenant')
            ? Tenant::where('kode_tenant', $this->option('tenant'))->get()
            : Tenant::where('aktif', true)->get();

        foreach ($tenants as $tenant) {
            app()->instance('tenant', $tenant);

            $this->info("Tenant: {$tenant->kode_tenant} — tahun {$tahun}");

            $hasil = $rekap->sinkronisasiOtomatis();

            $this->table(
                ['Metrik', 'Jumlah'],
                [
                    ['Diproses', $hasil['total_diproses']],
                    ['Berhasil', $hasil['berhasil']],
                    ['Gagal', $hasil['gagal']],
                ]
            );

            if (! empty($hasil['errors'])) {
                $this->warn('Usulan yang gagal:');
                foreach ($hasil['errors'] as $id => $msg) {
                    $this->line("  - usulan {$id}: {$msg}");
                }
            }
        }

        return self::SUCCESS;
    }
}