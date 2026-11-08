<?php

namespace App\Console\Commands;

use App\Models\Usulan;
use App\Models\VisiMisi;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class AnalisisUsulanAi extends Command
{
    protected $signature = 'ayo:analisis-usulan-ai {--tenant= : ID Tenant yang ingin dianalisis}';
    protected $description = 'Mencocokkan teks usulan warga dengan Definisi Operasional Misi menggunakan AI';

    public function handle()
    {
        $this->info('Memulai Analisis AI Penerjemahan Aspirasi...');

        $tenantId = $this->option('tenant');
        
        // Ambil semua Misi yang punya definisi operasional
        $misiList = VisiMisi::where('level', 'MISI')
            ->when($tenantId, fn($q) => $q->where('tenant_id', $tenantId))
            ->whereNotNull('definisi_operasional')
            ->where('definisi_operasional', '!=', '')
            ->get();

        if ($misiList->isEmpty()) {
            $this->warn('Tidak ada Misi yang memiliki Definisi Operasional. Proses dihentikan.');
            return;
        }

        // Ambil usulan yang belum dianalisis, atau yang teksnya berubah (opsional)
        $usulanQuery = Usulan::whereNotNull('id_kategori_item')
            ->when($tenantId, fn($q) => $q->where('tenant_id', $tenantId))
            ->whereNull('ai_misi_id'); // Fokus yang belum dianalisis

        $totalUsulan = $usulanQuery->count();
        if ($totalUsulan === 0) {
            $this->info('Semua usulan sudah dianalisis.');
            return;
        }

        $bar = $this->output->createProgressBar($totalUsulan);
        $bar->start();

        $berhasil = 0;
        $gagal = 0;

        $usulanQuery->chunk(100, function ($usulans) use ($misiList, $bar, &$berhasil, &$gagal) {
            foreach ($usulans as $usulan) {
                try {
                    $teksUsulan = strtolower(strip_tags($usulan->permasalahan . ' ' . $usulan->manfaat));
                    
                    $bestMisi = null;
                    $bestSkor = 0;

                    foreach ($misiList as $misi) {
                        $teksMisi = strtolower(strip_tags($misi->definisi_operasional));
                        
                        // Hitung kemiripan teks (menggunakan similar_text PHP)
                        // Di produksi, Anda bisa mengganti ini dengan pgvector (Embedding)
                        similar_text($teksUsulan, $teksMisi, $persen);
                        
                        if ($persen > $bestSkor) {
                            $bestSkor = $persen;
                            $bestMisi = $misi;
                        }
                    }

                    // Simpan hasil
                    if ($bestMisi && $bestSkor > 10) { // Minimal 10% kemiripan
                        $usulan->update([
                            'ai_misi_id' => $bestMisi->id,
                            'ai_skor_kecocokan' => round($bestSkor, 2),
                            'ai_dianalisis_pada' => now(),
                        ]);
                        $berhasil++;
                    } else {
                        // Jika tidak ada yang cocok, tandai sudah dianalisis tapi tanpa misi
                        $usulan->update([
                            'ai_dianalisis_pada' => now(),
                        ]);
                        $gagal++;
                    }
                } catch (\Throwable $e) {
                    Log::error("Gagal analisis usulan ID {$usulan->id}: " . $e->getMessage());
                }
                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine(2);
        $this->info("Selesai. Berhasil: {$berhasil} usulan. Tidak cocok: {$gagal} usulan.");
    }
}