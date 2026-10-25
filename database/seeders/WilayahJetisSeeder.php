<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Wilayah;

class WilayahJetisSeeder extends BaseTenantSeeder
{
    public function run(): void
    {
        $tenant = $this->bindTenant();

        $kec = Wilayah::firstOrCreate(
            ['kode' => '06', 'level' => 'KECAMATAN'],
            ['tenant_id' => $tenant->id, 'nama' => 'Kecamatan Jetis']
        );

        $kelurahan = [
            ['kode' => '06.01', 'nama' => 'Bumijo'],
            ['kode' => '06.02', 'nama' => 'Cokrodiningratan'],
            ['kode' => '06.03', 'nama' => 'Gowongan'],
        ];

        foreach ($kelurahan as $kel) {
            Wilayah::firstOrCreate(
                ['kode' => $kel['kode'], 'level' => 'KELURAHAN'],
                [
                    'tenant_id' => $tenant->id,
                    'nama' => $kel['nama'],
                    'id_induk' => $kec->id,
                ]
            );
        }

        // Operator Kecamatan Jetis
        User::updateOrCreate(
            ['email' => 'kec2@test.local'],
            [
                'tenant_id' => $tenant->id,
                'name' => 'Rina Kecamatan Jetis',
                'password' => bcrypt('password123'),
                'role' => 'OP_KECAMATAN',
                'id_wilayah' => $kec->id,
                'verifikasi_identitas' => 'NIK',
                'nik' => '3471000000000200',
                'aktif' => true,
            ]
        );

        $this->command->info("✅ Kecamatan Jetis + 3 kelurahan + operator (kec2@test.local) dibuat.");
    }
}