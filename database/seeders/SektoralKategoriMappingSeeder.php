<?php

namespace Database\Seeders;

use App\Models\KategoriItem;
use App\Models\SektoralDataset;
use App\Models\SektoralKategoriMapping;
use App\Models\Tenant;
use App\Models\Wilayah;
use Illuminate\Database\Seeder;

class SektoralKategoriMappingSeeder extends Seeder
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

        $datasets = SektoralDataset::where('tenant_id', $tenant->id)->get()->keyBy('nama');
        $kemiskinan = $datasets->get('Persentase Penduduk Miskin');
        $gini       = $datasets->get('Gini Rasio');
        $ekonomi    = $datasets->get('Laju Pertumbuhan Ekonomi (PDRB)');
        $ipm        = $datasets->get('Indeks Pembangunan Manusia (IPM)');
        $tpt        = $datasets->get('Tingkat Pengangguran Terbuka (TPT)');

        if (!$kemiskinan) {
            $this->command->error('❌ Dataset belum ada. Jalankan SektoralDatasetSeeder dulu.');
            return;
        }

        $kategoris = KategoriItem::where('tenant_id', $tenant->id)->where('aktif', true)->get();

        if ($kategoris->isEmpty()) {
            $this->command->warn('⚠️  Belum ada kategori_item aktif untuk tenant ' . $tenant->id . '. Seeder dilewati — isi manual via UI nanti.');
            return;
        }

        $rules = [
            '/posyandu|kesehatan|puskesmas|stunting|gizi|bayi|balita/i' => [
                ['dataset' => $kemiskinan, 'relevansi' => 40, 'catatan' => 'Kesehatan berpengaruh ke kemiskinan'],
                ['dataset' => $ipm, 'relevansi' => 80, 'catatan' => 'Kesehatan komponen IPM'],
            ],
            '/jalan|drainase|sanitasi|air bersih|infrastruktur/i' => [
                ['dataset' => $ekonomi, 'relevansi' => 60, 'catatan' => 'Infrastruktur dorong pertumbuhan ekonomi'],
                ['dataset' => $ipm, 'relevansi' => 50, 'catatan' => 'Infrastruktur dukung standar hidup'],
            ],
            '/bansos|bantuan sosial|sosial|bantuan|pemberdayaan|kewilayahan|komunitas/i' => [
                ['dataset' => $kemiskinan, 'relevansi' => 85, 'catatan' => 'Pemberdayaan sosial kurangi kemiskinan'],
                ['dataset' => $gini, 'relevansi' => 70, 'catatan' => 'Pemberdayaan kurangi ketimpangan'],
            ],
            '/pendidikan|sekolah|beasiswa|guru|siswa|paud/i' => [
                ['dataset' => $ipm, 'relevansi' => 90, 'catatan' => 'Pendidikan komponen utama IPM'],
                ['dataset' => $tpt, 'relevansi' => 60, 'catatan' => 'Pendidikan kurangi pengangguran'],
            ],
            '/pelatihan|umkm|usaha|ekonomi|kerja|tenaga kerja/i' => [
                ['dataset' => $ekonomi, 'relevansi' => 80, 'catatan' => 'UMKM dorong pertumbuhan ekonomi'],
                ['dataset' => $tpt, 'relevansi' => 70, 'catatan' => 'Pelatihan kurangi pengangguran'],
            ],
        ];

        $created = 0;
        foreach ($kategoris as $kat) {
            foreach ($rules as $pattern => $mappings) {
                if (preg_match($pattern, $kat->nama_kategori)) {
                    foreach ($mappings as $m) {
                        if (!$m['dataset']) continue;
                        SektoralKategoriMapping::updateOrCreate(
                            [
                                'tenant_id' => $tenant->id,
                                'tahun_kamus' => $kat->tahun_kamus,
                                'id_kategori_item' => $kat->id,
                                'sektoral_dataset_id' => $m['dataset']->id,
                            ],
                            [
                                'relevansi' => $m['relevansi'],
                                'catatan' => $m['catatan'],
                                'dibuat_oleh' => null,
                            ]
                        );
                        $created++;
                    }
                }
            }
        }

        $this->command->info("✅ SektoralKategoriMappingSeeder: {$created} pemetaan dibuat dari {$kategoris->count()} kategori aktif.");
    }
}