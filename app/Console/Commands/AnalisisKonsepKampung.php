<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\KonsepKampung;
use App\Models\Tenant;
use App\Services\AiMatchingService;

class AnalisisKonsepKampung extends Command
{
    protected $signature = 'ayo:analisis-konsep-kampung {tahun?} {--tenant=YOG}';
    protected $description = 'Menganalisis kualitas teks Konsep Kampung dan keselarasannya dengan Kelurahan';

    public function handle()
    {
        $tenantKode = $this->option('tenant');
        $tenant = Tenant::where('kode_tenant', $tenantKode)->first();
        if (!$tenant) { $this->error("Tenant tidak ditemukan."); return; }
        
        app()->instance('tenant', $tenant);
        $tahun = $this->argument('tahun') ?? tahun_siklus_aktif();
        $this->info("Memproses untuk: {$tenant->nama_pemda} (TA {$tahun})");

        $kampungs = KonsepKampung::whereHas('konsepKelurahan', function($q) use ($tahun) {
            $q->where('tahun_siklus', $tahun);
        })->with('konsepKelurahan')->get();

        if ($kampungs->isEmpty()) {
            $this->info("Tidak ada data Konsep Kampung untuk tahun tersebut.");
            return;
        }

        $aiSvc = app(AiMatchingService::class);
        $bar = $this->output->createProgressBar($kampungs->count());
        $bar->start();

        foreach ($kampungs as $kampung) {
            // Hanya proses yang belum dianalisis (opsional, hapus if jika mau paksa semua)
            if (!$kampung->ai_dianalisis_pada) {
                $temaKelurahan = $kampung->konsepKelurahan->tema_utama ?? '-';
                $aiSvc->analisisKualitasKonsepKampung($kampung, $temaKelurahan);
                usleep(500000); // Jeda 0.5 detik
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("Selesai!");
    }
}