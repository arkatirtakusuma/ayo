<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\Wilayah;

class WilayahSeeder extends BaseTenantSeeder
{
    public function run(): void
    {
        $tenant = Tenant::where('kode_tenant', 'YOG')->firstOrFail();
        app()->instance('tenant', $tenant);

        $kecamatan = [
            ['kode' => '14', 'nama' => 'Tegalrejo', 'kelurahan' => [
                ['kode' => '14.01', 'nama' => 'Karangwaru'],
                ['kode' => '14.02', 'nama' => 'Tegalrejo'],
                ['kode' => '14.03', 'nama' => 'Bener'],
                ['kode' => '14.04', 'nama' => 'Kricak'],
            ]],
        ];

        foreach ($kecamatan as $kec) {
            $kecModel = Wilayah::firstOrCreate(
                ['kode' => $kec['kode'], 'level' => 'KECAMATAN'],
                [
                    'nama' => 'Kecamatan ' . $kec['nama'],
                    'tenant_id' => $tenant->id,
                ]
            );

            foreach ($kec['kelurahan'] as $kel) {
                Wilayah::firstOrCreate(
                    ['kode' => $kel['kode'], 'level' => 'KELURAHAN'],
                    [
                        'nama' => $kel['nama'],
                        'id_induk' => $kecModel->id,
                        'tenant_id' => $tenant->id,
                    ]
                );
            }
        }
    }
}