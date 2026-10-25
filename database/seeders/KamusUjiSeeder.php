<?php

namespace Database\Seeders;

use App\Models\ItemKamusUsulan;
use App\Models\ItemKriteriaKewenangan;
use App\Models\KategoriItem;
use App\Models\Skpd;
use App\Models\Tenant;

class KamusUjiSeeder extends BaseTenantSeeder
{
    public function run(): void
    {
        $tenant = Tenant::where('kode_tenant', 'YOG')->firstOrFail();
        app()->instance('tenant', $tenant);

        $items = [
            [
                'kode_kategori' => 'PU-022',
                'nama_kategori' => 'Perbaikan Trotoar',
                'nama_item' => 'Perbaikan/Pemeliharaan Trotoar',
                'definisi' => 'Perbaikan dan pemeliharaan trotoar untuk pejalan kaki pada jalan lingkungan maupun jalan kota. Meliputi penggantian paving, perbaikan kerusakan, penambahan railing.',
                'satuan' => 'm2',
                'harga_min' => 1500000,
                'harga_max' => 4000000,
                'kriteria' => [
                    ['prioritas' => 1, 'nama' => 'Trotoar pada jalan kota (Kepwal 471)', 'kewenangan' => 'SKPD', 'is_default' => false],
                    ['prioritas' => 2, 'nama' => 'Trotoar jalan lingkungan non-aspal', 'kewenangan' => 'KECAMATAN', 'is_default' => true],
                ],
            ],
            [
                'kode_kategori' => 'PU-023',
                'nama_kategori' => 'Penerangan Jalan Umum',
                'nama_item' => 'Pemeliharaan Penerangan Jalan Umum (PJU) Lingkungan',
                'definisi' => 'Pemeliharaan dan perbaikan lampu penerangan jalan umum lingkungan. Meliputi penggantian lampu mati, perbaikan fitting, MCB, dan instalasi kabel. Untuk keamanan dan kenyamanan warga pada malam hari.',
                'satuan' => 'titik',
                'harga_min' => 350000,
                'harga_max' => 3500000,
                'kriteria' => [
                    ['prioritas' => 1, 'nama' => 'PJU pada jalan kota utama', 'kewenangan' => 'SKPD', 'is_default' => false],
                    ['prioritas' => 2, 'nama' => 'PJU lingkungan/gang/kampung', 'kewenangan' => 'KECAMATAN', 'is_default' => true],
                ],
            ],
            [
                'kode_kategori' => 'PU-024',
                'nama_kategori' => 'Pemeliharaan Saluran Air Hujan',
                'nama_item' => 'Pemeliharaan Saluran Air Hujan (SAH) / Drainase di Wilayah',
                'definisi' => 'Pelumpuran, perbaikan kerusakan, dan pembersihan saluran air hujan atau drainase di lingkungan. Untuk mencegah genangan dan banjir saat hujan. Meliputi saluran terbuka dan tertutup.',
                'satuan' => 'm',
                'harga_min' => 200000,
                'harga_max' => 850000,
                'kriteria' => [
                    ['prioritas' => 1, 'nama' => 'SAH penampang > 50x50 cm (jalan kota)', 'kewenangan' => 'SKPD', 'is_default' => false],
                    ['prioritas' => 2, 'nama' => 'SAH penampang kecil < 50 cm', 'kewenangan' => 'KECAMATAN', 'is_default' => true],
                ],
            ],
            [
                'kode_kategori' => 'PU-025',
                'nama_kategori' => 'Penghijauan Lingkungan',
                'nama_item' => 'Perencanaan, Pembangunan dan Pemeliharaan Penghijauan (Taman, Pohon Perindang, Pergola)',
                'definisi' => 'Penanaman pohon perindang, pembuatan taman kecil, atau pergola di jalan lingkungan dan permukiman. Untuk menambah keindahan, kenyamanan, dan area hijau di kampung warga.',
                'satuan' => 'unit',
                'harga_min' => 500000,
                'harga_max' => 5000000,
                'kriteria' => [
                    ['prioritas' => 1, 'nama' => 'Penghijauan pada RTHP milik Pemkot', 'kewenangan' => 'SKPD', 'is_default' => false],
                    ['prioritas' => 2, 'nama' => 'Penghijauan pada jalan lingkungan/permukiman', 'kewenangan' => 'KECAMATAN', 'is_default' => true],
                ],
            ],
        ];

        $skpdDpupkp = Skpd::where('kode', 'DPUPKP')->first();

        foreach ($items as $i => $data) {
            $kategori = KategoriItem::firstOrCreate(
                ['tahun_kamus' => 2027, 'kode_kategori' => $data['kode_kategori']],
                [
                    'tenant_id' => $tenant->id,
                    'nama_kategori' => $data['nama_kategori'],
                    'status_perubahan' => 'BARU',
                ]
            );

            $item = ItemKamusUsulan::firstOrCreate(
                ['kode_ayo' => 'AYO-YOG-2027-' . $data['kode_kategori'] . '-000001'],
                [
                    'tenant_id' => $tenant->id,
                    'tahun_kamus' => 2027,
                    'id_kategori_item' => $kategori->id,
                    'nama_item' => $data['nama_item'],
                    'definisi_operasional' => $data['definisi'],
                    'harga_satuan_min' => $data['harga_min'],
                    'harga_satuan_max' => $data['harga_max'],
                    'satuan' => $data['satuan'],
                    'status_perubahan' => 'BARU',
                    'aktif' => true,
                ]
            );

            foreach ($data['kriteria'] as $k) {
                ItemKriteriaKewenangan::firstOrCreate(
                    ['id_item' => $item->id, 'prioritas' => $k['prioritas']],
                    [
                        'tenant_id' => $tenant->id,
                        'nama_kriteria' => $k['nama'],
                        'kewenangan_hasil' => $k['kewenangan'],
                        'id_skpd_pelaksana' => $k['kewenangan'] === 'SKPD' ? $skpdDpupkp?->id : null,
                        'is_default' => $k['is_default'],
                        'tipe_evaluasi' => 'MANUAL',
                    ]
                );
            }
        }

        $this->command->info('✅ Kamus uji ditambahkan: 4 item di 4 kategori berbeda.');
    }
}