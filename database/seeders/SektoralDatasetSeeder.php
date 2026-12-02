<?php

namespace Database\Seeders;

use App\Models\SektoralDataset;
use App\Models\SektoralIndikator;
use App\Models\SektoralNilai;
use App\Models\SektoralOpd;
use App\Models\Tenant;
use App\Models\Wilayah;
use Illuminate\Database\Seeder;

class SektoralDatasetSeeder extends Seeder
{
    public function run(): void
    {
        $firstWilayah = Wilayah::withoutGlobalScopes()
            ->where('level', 'KECAMATAN')
            ->first();

        if (!$firstWilayah) {
            $this->command->error('❌ Tidak ada wilayah KECAMATAN.');
            return;
        }

        $tenantId = $firstWilayah->tenant_id;
        $tenant = Tenant::withoutGlobalScopes()->find($tenantId);

        if (!$tenant) {
            $this->command->error("❌ Tenant ID {$tenantId} tidak ditemukan.");
            return;
        }

        app()->instance('tenant', $tenant);
        $this->command->info("ℹ️  Menggunakan Tenant ID {$tenant->id}");

        $bps = SektoralOpd::where('tenant_id', $tenant->id)
            ->where('satudata_opd_id', 1)
            ->first();

        if (!$bps) {
            $this->command->error('❌ OPD BPS belum ada. Jalankan SektoralOpdSeeder dulu.');
            return;
        }

        // ============ 1. ANGKA KEMISKINAN ============
        $kemiskinan = SektoralDataset::updateOrCreate(
            ['tenant_id' => $tenant->id, 'satudata_dataset_id' => 1001],
            [
                'tenant_id' => $tenant->id,
                'sektoral_opd_id' => $bps->id,
                'nama' => 'Persentase Penduduk Miskin',
                'bidang_urusan_nama' => 'Sosial',
                'satuan' => 'Persen',
                'definisi' => 'Persentase penduduk yang berada di bawah garis kemiskinan.',
                'is_prioritas' => true,
                'diambil_pada' => now(),
            ]
        );

        $nilaiKemiskinan = [2020 => 7.2, 2021 => 7.0, 2022 => 6.8, 2023 => 6.5, 2024 => 6.3, 2025 => 6.0];
        foreach ($nilaiKemiskinan as $tahun => $val) {
            SektoralNilai::updateOrCreate(
                ['sektoral_dataset_id' => $kemiskinan->id, 'tahun' => $tahun, 'id_wilayah' => null],
                ['nilai' => $val, 'nilai_teks' => (string) $val]
            );
        }

        // Indikator per kecamatan (2025)
        $kecamatanMiskin = [
            'Mantrijeron' => 5.5, 'Kraton' => 6.2, 'Mergangsan' => 4.8, 'Umbulharjo' => 7.5,
            'Kotagede' => 8.2, 'Gondokusuman' => 5.0, 'Danurejan' => 4.5, 'Pakualaman' => 4.0,
            'Gondomanan' => 5.8, 'Ngampilan' => 7.8, 'Wirobrajan' => 6.5, 'Gedongtengen' => 6.0,
            'Jetis' => 5.2, 'Tegalrejo' => 6.8,
        ];
        $matched = 0;
        foreach ($kecamatanMiskin as $namaKec => $nilai) {
            $wil = Wilayah::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('level', 'KECAMATAN')
                ->where('nama', 'ilike', $namaKec)
                ->first();

            if (!$wil) {
                $this->command->warn("⚠️  Kecamatan '{$namaKec}' tidak ditemukan, skip.");
                continue;
            }

            SektoralIndikator::updateOrCreate(
                [
                    'sektoral_dataset_id' => $kemiskinan->id,
                    'id_wilayah' => $wil->id,
                    'tahun' => 2025,
                    'nama' => 'Kemiskinan per Kecamatan',
                ],
                ['nilai' => $nilai, 'nilai_teks' => (string) $nilai]
            );
            $matched++;
        }
        $this->command->info("ℹ️  Indikator kecamatan match: {$matched}/14");

        // ============ 2. GINI RASIO ============
        $gini = SektoralDataset::updateOrCreate(
            ['tenant_id' => $tenant->id, 'satudata_dataset_id' => 1002],
            [
                'tenant_id' => $tenant->id,
                'sektoral_opd_id' => $bps->id,
                'nama' => 'Gini Rasio',
                'bidang_urusan_nama' => 'Sosial',
                'satuan' => 'Indeks',
                'definisi' => 'Ukuran ketimpangan distribusi pendapatan (0 = merata, 1 = timpang).',
                'is_prioritas' => true,
                'diambil_pada' => now(),
            ]
        );
        $nilaiGini = [2020 => 0.42, 2021 => 0.41, 2022 => 0.43, 2023 => 0.42, 2024 => 0.41, 2025 => 0.40];
        foreach ($nilaiGini as $tahun => $val) {
            SektoralNilai::updateOrCreate(
                ['sektoral_dataset_id' => $gini->id, 'tahun' => $tahun, 'id_wilayah' => null],
                ['nilai' => $val, 'nilai_teks' => (string) $val]
            );
        }

        // ============ 3. LAJU PERTUMBUHAN EKONOMI ============
        $ekonomi = SektoralDataset::updateOrCreate(
            ['tenant_id' => $tenant->id, 'satudata_dataset_id' => 1003],
            [
                'tenant_id' => $tenant->id,
                'sektoral_opd_id' => $bps->id,
                'nama' => 'Laju Pertumbuhan Ekonomi (PDRB)',
                'bidang_urusan_nama' => 'Ekonomi',
                'satuan' => 'Persen',
                'definisi' => 'Laju pertumbuhan Produk Domestik Regional Bruto atas dasar harga konstan.',
                'is_prioritas' => true,
                'diambil_pada' => now(),
            ]
        );
        $nilaiEkonomi = [2020 => -2.5, 2021 => 3.5, 2022 => 5.1, 2023 => 5.2, 2024 => 5.0, 2025 => 5.3];
        foreach ($nilaiEkonomi as $tahun => $val) {
            SektoralNilai::updateOrCreate(
                ['sektoral_dataset_id' => $ekonomi->id, 'tahun' => $tahun, 'id_wilayah' => null],
                ['nilai' => $val, 'nilai_teks' => (string) $val]
            );
        }

        // ============ 4. IPM ============
        $ipm = SektoralDataset::updateOrCreate(
            ['tenant_id' => $tenant->id, 'satudata_dataset_id' => 1004],
            [
                'tenant_id' => $tenant->id,
                'sektoral_opd_id' => $bps->id,
                'nama' => 'Indeks Pembangunan Manusia (IPM)',
                'bidang_urusan_nama' => 'Perencanaan',
                'satuan' => 'Indeks',
                'definisi' => 'Ukuran capaian pembangunan manusia berbasis kesehatan, pendidikan, dan standar hidup.',
                'is_prioritas' => true,
                'diambil_pada' => now(),
            ]
        );
        $nilaiIpm = [2020 => 78.5, 2021 => 78.8, 2022 => 79.2, 2023 => 79.5, 2024 => 79.8, 2025 => 80.1];
        foreach ($nilaiIpm as $tahun => $val) {
            SektoralNilai::updateOrCreate(
                ['sektoral_dataset_id' => $ipm->id, 'tahun' => $tahun, 'id_wilayah' => null],
                ['nilai' => $val, 'nilai_teks' => (string) $val]
            );
        }

        // ============ 5. TPT ============
        $tpt = SektoralDataset::updateOrCreate(
            ['tenant_id' => $tenant->id, 'satudata_dataset_id' => 1005],
            [
                'tenant_id' => $tenant->id,
                'sektoral_opd_id' => $bps->id,
                'nama' => 'Tingkat Pengangguran Terbuka (TPT)',
                'bidang_urusan_nama' => 'Tenaga Kerja',
                'satuan' => 'Persen',
                'definisi' => 'Persentase angkatan kerja yang menganggur.',
                'is_prioritas' => true,
                'diambil_pada' => now(),
            ]
        );
        $nilaiTpt = [2020 => 6.5, 2021 => 5.8, 2022 => 5.2, 2023 => 4.8, 2024 => 4.5, 2025 => 4.3];
        foreach ($nilaiTpt as $tahun => $val) {
            SektoralNilai::updateOrCreate(
                ['sektoral_dataset_id' => $tpt->id, 'tahun' => $tahun, 'id_wilayah' => null],
                ['nilai' => $val, 'nilai_teks' => (string) $val]
            );
        }

        $this->command->info('✅ SektoralDatasetSeeder: 5 dataset + nilai tahunan + indikator per kecamatan dibuat.');
    }
}