<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Usulan;
use App\Models\VisiMisi;
use App\Models\Tenant;
use App\Services\AiMatchingService;

class AnalisisSasaranUsulan extends Command
{
    protected $signature = 'ayo:analisis-sasaran-usulan {tahun?} {--tenant=YOG}';
    protected $description = 'Mencocokkan usulan warga ke Sasaran RPJMD menggunakan AI';

    public function handle()
    {
        $tenantKode = $this->option('tenant');
        $tenant = Tenant::where('kode_tenant', $tenantKode)->first();
        if (!$tenant) { $this->error("Tenant '{$tenantKode}' tidak ditemukan."); return; }
        app()->instance('tenant', $tenant);
        $tahun = $this->argument('tahun') ?? tahun_siklus_aktif();

        // Ambil SASARAN, bukan MISI
        $sasaranList = VisiMisi::where('tenant_id', $tenant->id)
            ->where('level', 'SASARAN')
            ->where('tahun_mulai', '<=', $tahun)
            ->where('tahun_akhir', '>=', $tahun)
            ->get();

        if ($sasaranList->isEmpty()) { $this->error("Tidak ada Sasaran untuk tahun {$tahun}."); return; }

        $usulans = Usulan::where('tenant_id', $tenant->id)
            ->where('tahun_siklus', $tahun)
            ->whereNull('ai_sasaran_id')
            ->get();

        if ($usulans->isEmpty()) { $this->info("Semua usulan sudah dipetakan."); return; }

        $this->info("Memproses {$usulans->count()} usulan ke Sasaran...");
        $aiSvc = app(AiMatchingService::class);
        $bar = $this->output->createProgressBar($usulans->count());
        $bar->start();

        foreach ($usulans as $usulan) {
            $aiSvc->analisisSasaranUsulan($usulan, $sasaranList);
            usleep(500000);
            $bar->advance();
        }
        $bar->finish();
        $this->newLine();
        $this->info("Selesai!");
    }
}