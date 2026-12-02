<?php

namespace Database\Seeders;

use App\Models\SektoralOpd;
use App\Models\Tenant;
use App\Models\Wilayah;
use Illuminate\Database\Seeder;

class SektoralOpdSeeder extends Seeder
{
    public function run(): void
    {
        // Resolve tenant dengan cara yang aman (mengambil dari Wilayah pertama)
        $tenantId = \App\Models\Wilayah::withoutGlobalScopes()->where('level', 'KECAMATAN')->first()->tenant_id;

        $opds = [
            [
                'nama' => 'Badan Pusat Statistik Kota Yogyakarta',
                'id_api_satudata' => 'DSWGhwYqszMW4QZKUHavwr-3AlHYUBjq14oDZzdvg5SoS3gj',
                'is_prioritas' => true,
            ],
            [
                'nama' => 'Bappeda Kota Yogyakarta',
                'id_api_satudata' => 'J8KDNEipW5eCH-QkmcBXJdXvL1lTBjXTa6ZR-JUVVlkT5Xmd',
                'is_prioritas' => true,
            ],
            [
                'nama' => 'Dinas Sosial Kota Yogyakarta',
                'id_api_satudata' => '8zGlKSuYbLKtLK8CwQSfscImisBoRmnoXIerFqLTkkSmj4d7',
                'is_prioritas' => true,
            ],
        ];

        foreach ($opds as $opd) {
            \App\Models\SektoralOpd::updateOrCreate(
                ['tenant_id' => $tenantId, 'nama' => $opd['nama']],
                [
                    'id_api_satudata' => $opd['id_api_satudata'],
                    'is_prioritas' => $opd['is_prioritas'],
                ]
            );
        }
    }
}