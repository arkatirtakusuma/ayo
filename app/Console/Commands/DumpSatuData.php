<?php

namespace App\Console\Commands;

use App\Models\SektoralOpd;
use App\Services\SatuDataService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class DumpSatuData extends Command
{
    protected $signature = 'ayo:dump-satudata {--dataset=Kemiskinan : Nama dataset yang dicari (bisa sebagian)}';
    protected $description = 'Dump respons mentah API Satu Data untuk 1 dataset ke storage/app (untuk debug)';

    public function handle(SatuDataService $service)
    {
        $targetName = $this->option('dataset');

        // Cari OPD BPS dengan berbagai kemungkinan nama (lebih robust)
        $opd = SektoralOpd::where('nama', 'like', '%BPS%')
            ->orWhere('nama', 'like', '%Badan Pusat Statistik%')
            ->orWhere('nama', 'like', '%Statistik%')
            ->first();

        if (!$opd) {
            $this->error('OPD BPS tidak ditemukan di DB.');
            $this->line('Daftar OPD yang tersedia di database:');
            foreach (SektoralOpd::take(20)->get(['id', 'nama']) as $o) {
                $this->line("  - [{$o->id}] {$o->nama}");
            }
            return 1;
        }

        $this->line("Menggunakan OPD: {$opd->nama} (ID API: {$opd->id_api_satudata})");

        if (!$opd->id_api_satudata) {
            $this->error('OPD BPS tidak punya id_api_satudata. Jalankan "Tarik Daftar OPD" dulu dari halaman admin.');
            return 1;
        }

        $this->line("Mencari dataset '{$targetName}' di OPD BPS...");
        $datasets = $service->getDataset($opd->id_api_satudata);
        $datasetsList = $datasets['data'] ?? $datasets;

        // Pencarian lebih fleksibel (case-insensitive + partial match)
        $found = collect($datasetsList)->first(function ($d) use ($targetName) {
            $nama = $d['nama'] ?? $d['name'] ?? '';
            return stripos($nama, $targetName) !== false;
        });

        if (!$found) {
            $this->error("Dataset '{$targetName}' tidak ditemukan di API.");
            $this->line('');
            $this->line('Dataset yang tersedia di OPD ' . $opd->nama . ':');
            foreach (collect($datasetsList)->take(30) as $d) {
                $this->line('  - ' . ($d['nama'] ?? '(tanpa nama)'));
            }
            return 1;
        }

        $this->info("Ditemukan: {$found['nama']}");
        $this->line('ID API: ' . ($found['id'] ?? '-'));

        $detail = $service->getDatasetDetail($found['id']);
        if (empty($detail)) {
            $this->error('Respons detail kosong. Kemungkinan: API menolak, timeout, atau dataset tidak punya detail.');
            $this->line('Cek storage/logs/laravel.log untuk detail error.');
            return 1;
        }

        $path = storage_path('app/satudata-' . Str::slug($targetName) . '.json');
        file_put_contents($path, json_encode($detail, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $lines = substr_count(file_get_contents($path), "\n") + 1;
        $this->info("Tersimpan di: {$path}");
        $this->line("Total baris: {$lines}");

        // ===========================================================
        // RINGKASAN STRUKTUR YANG LEBIH INFORMATIF
        // ===========================================================
        $root = $detail['data'] ?? $detail;
        $this->newLine();
        $this->line('--- Ringkasan Struktur ---');
        $this->line('Tipe root: ' . gettype($root));
        if (!is_array($root)) {
            return 0;
        }

        $this->line('Key root: ' . implode(', ', array_slice(array_keys($root), 0, 20)));

        // Cek year_values utama
        if (isset($root['year_values']) && is_array($root['year_values'])) {
            $count = count($root['year_values']);
            $nonNull = collect($root['year_values'])->filter(function ($yv) {
                return isset($yv['nilai_numerik']) && $yv['nilai_numerik'] !== null;
            })->count();
            $this->line("year_values utama: {$count} baris (yang berisi nilai_numerik: {$nonNull})");

            // Tampilkan 1 sampel
            if ($count > 0) {
                $first = $root['year_values'][0];
                $this->line("  Contoh: tahun=" . ($first['tahun'] ?? '?') . ", nilai_numerik=" . ($first['nilai_numerik'] ?? 'null'));
            }
        }

        // Cek indikator[]
        if (isset($root['indikator']) && is_array($root['indikator'])) {
            $countInd = count($root['indikator']);
            $this->line('');
            $this->line("indikator[]: {$countInd} sub-variabel");

            $totalSubValues = 0;
            foreach ($root['indikator'] as $ind) {
                $subCount = count($ind['year_values'] ?? []);
                $totalSubValues += $subCount;
                $nama = $ind['nama'] ?? '(tanpa nama)';
                $nilaiContoh = collect($ind['year_values'] ?? [])->first()['nilai_numerik'] ?? null;
                $this->line("  - {$nama} ({$subCount} nilai, contoh: {$nilaiContoh})");
            }
            $this->line("Total nilai di indikator[]: {$totalSubValues}");
        }

        // Kesimpulan cepat: apakah ini dataset yang "kaya" atau "kosong"?
        $this->newLine();
        $hasMainValues = collect($root['year_values'] ?? [])->filter(fn($yv) => $yv['nilai_numerik'] ?? null !== null)->count() > 0;
        $hasIndicatorValues = collect($root['indikator'] ?? [])->sum(fn($ind) => count($ind['year_values'] ?? [])) > 0;

        if ($hasMainValues) {
            $this->info('✓ Dataset ini punya nilai tahunan di year_values utama.');
        } elseif ($hasIndicatorValues) {
            $this->info('✓ Dataset ini punya nilai tahunan di indikator[] (sub-variabel). Sync akan membacanya otomatis.');
        } else {
            $this->warn('⚠ Dataset ini tidak punya nilai tahunan sama sekali (year_values null & indikator kosong).');
            $this->line('Ini normal untuk dataset yang hanya berisi metadata/dokumen.');
        }

        return 0;
    }
}