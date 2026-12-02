<?php

namespace App\Console\Commands;

use App\Models\SektoralOpd;
use App\Services\SatuDataService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class DumpSatuData extends Command
{
    protected $signature = 'ayo:dump-satudata {--dataset=Kemiskinan : Nama dataset yang dicari}';
    protected $description = 'Dump respons mentah API Satu Data untuk 1 dataset ke storage/app (untuk debug)';

    public function handle(SatuDataService $service)
    {
        $targetName = $this->option('dataset');

        $opd = SektoralOpd::where('nama', 'like', '%Badan Pusat Statistik%')->first();
        if (!$opd) {
            $this->error('OPD BPS tidak ditemukan di DB.');
            return 1;
        }

        $this->line("Mencari dataset '{$targetName}' di OPD BPS...");
        $datasets = $service->getDataset($opd->id_api_satudata);
        $found = collect($datasets['data'] ?? [])->firstWhere('nama', $targetName);
        if (!$found) {
            $this->error("Dataset '{$targetName}' tidak ditemukan di API.");
            $this->line('Dataset yang tersedia:');
            foreach (collect($datasets['data'] ?? [])->take(20) as $d) {
                $this->line(' - ' . ($d['nama'] ?? '(tanpa nama)'));
            }
            return 1;
        }

        $this->info("Ditemukan: {$found['nama']}");
        $this->line('ID API: ' . ($found['id'] ?? '-'));

        $detail = $service->getDatasetDetail($found['id']);
        if (empty($detail)) {
            $this->error('Respons detail kosong. Cek log / koneksi.');
            return 1;
        }

        $path = storage_path('app/satudata-' . Str::slug($targetName) . '.json');
        file_put_contents($path, json_encode($detail, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $lines = substr_count(file_get_contents($path), "\n") + 1;
        $this->info("Tersimpan di: {$path}");
        $this->line("Total baris: {$lines}");

        // Ringkasan cepat struktur respons
        $root = $detail['data'] ?? $detail;
        $this->newLine();
        $this->line('--- Ringkasan Struktur ---');
        $this->line('Tipe root: ' . gettype($root));
        if (is_array($root)) {
            $this->line('Key root: ' . implode(', ', array_slice(array_keys($root), 0, 20)));
            if (isset($root['year_values'])) {
                $this->line('year_values: ' . count($root['year_values']) . ' baris');
            }
            if (isset($root['indikator'])) {
                $this->line('indikator: ' . count($root['indikator']) . ' baris');
            }
        }

        return 0;
    }
}