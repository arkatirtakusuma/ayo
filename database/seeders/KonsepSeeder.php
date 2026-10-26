<?php

namespace Database\Seeders;

use App\Models\KonsepKelurahan;
use App\Models\KonsepKampung;
use App\Models\Wilayah;

class KonsepSeeder extends BaseTenantSeeder
{
    public function run(): void
    {
        $tenant = $this->bindTenant();

        $data = [
            '14.01' => [
                'tema' => 'Karangwaru Wisata Rakyat yang melambangkan pusat urban yang mengutamakan keberlanjutan dan green economy, merangkum harmonisasi hunian, ekonomi dan lingkungan dalam konsep Kampung Lestari Perkotaan.',
                'lokasi' => 'Jalur Riverside, Petinggen, Karangwaru Lor, Blunyahrejo, Karangwaru Kidul, Bangirejo',
                'status' => 'DISEPAKATI_FORUM',
                'kampung' => [
                    ['nama' => 'Petinggen', 'konsep' => 'Kampung Hijau, Asri, Kreatif dan Mandiri', 'lokasi' => 'Urban farming dan Warucraft'],
                    ['nama' => 'Karangwaru Lor', 'konsep' => 'Kampung Hijau Wisata Edukasi dan Budaya', 'lokasi' => 'Omsimas learning center dan Merti Kali'],
                    ['nama' => 'Blunyahrejo', 'konsep' => 'Kampung Wisata Hijau dan Budaya', 'lokasi' => 'Kebun Markisa dan Panggung Seni'],
                ],
            ],
            '14.02' => [
                'tema' => 'Tegalrejo Kampung Produktif dan Berdaya Saing Berbasis Ekonomi Kreatif dan Pertanian Perkotaan.',
                'lokasi' => 'Kampung Tegalrejo Lor, Tegalrejo Kidul, dan sekitarnya',
                'status' => 'DIVERIFIKASI_BAPPEDA',
                'kampung' => [],
            ],
            '14.03' => [
                'tema' => 'Bener Kampung Sehat, Hijau, dan Guyub.',
                'lokasi' => 'Kampung Bener Lor dan Bener Kidul',
                'status' => 'DRAFT',
                'kampung' => [],
            ],
            '06.01' => [
                'tema' => 'Bumijo Kampung Wisata Sejarah dan Edukasi Budaya.',
                'lokasi' => 'Kawasan Bumijo dan sekitarnya',
                'status' => 'DISEPAKATI_FORUM',
                'kampung' => [
                    ['nama' => 'Bumijo Lor', 'konsep' => 'Kampung Sejarah dan Heritage', 'lokasi' => 'Jalur heritage dan sanggar budaya'],
                ],
            ],
            '06.02' => [
                'tema' => 'Cokrodiningratan Kampung Kreatif Berbasis Digital dan Ekonomi Hijau.',
                'lokasi' => 'Cokrodiningratan dan sekitarnya',
                'status' => 'DIVERIFIKASI_BAPPEDA',
                'kampung' => [],
            ],
            '14.04' => [
                'tema' => 'Kricak Kampung Ramah Keluarga dan Berdaya Saing Berbasis Ekonomi Kreatif.',
                'lokasi' => 'Kricak Lor, Kricak Kidul, dan sekitarnya',
                'status' => 'DIVERIFIKASI_KECAMATAN',
                'kampung' => [],
            ],
        ];

        foreach ($data as $kodeKel => $d) {
            $kel = Wilayah::where('kode', $kodeKel)->where('level', 'KELURAHAN')->first();
            if (! $kel) continue;

            $konsep = KonsepKelurahan::updateOrCreate(
                ['id_wilayah' => $kel->id, 'tahun_siklus' => 2027],
                [
                    'tenant_id' => $tenant->id,
                    'tema_utama' => $d['tema'],
                    'lokasi_prioritas_utama' => $d['lokasi'],
                    'status' => $d['status'],
                    'disepakati_lurah_pada' => $d['status'] !== 'DRAFT' ? now()->subDays(10) : null,
                    'disepakati_forum_pada' => $d['status'] !== 'DRAFT' ? now()->subDays(9) : null,
                ]
            );

            foreach ($d['kampung'] as $i => $k) {
                KonsepKampung::updateOrCreate(
                    ['id_konsep_kelurahan' => $konsep->id, 'nama_kampung' => $k['nama']],
                    [
                        'tenant_id' => $tenant->id,
                        'konsep_pembangunan' => $k['konsep'],
                        'lokasi_prioritas' => $k['lokasi'],
                        'urutan' => $i + 1,
                    ]
                );
            }
        }

        $this->command->info("✅ Konsep kelurahan untuk 5 kelurahan dibuat.");
    }
}