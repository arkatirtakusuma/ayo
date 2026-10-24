<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Wilayah;

class UserSeeder extends BaseTenantSeeder
{
    public function run(): void
    {
        $tenant = $this->bindTenant();

        $kel = Wilayah::where('level', 'KELURAHAN')->first();

        User::firstOrCreate(
            ['nik' => '3471000000000001'],
            [
                'tenant_id' => $tenant->id,
                'name' => 'Budi Warga',
                'email' => 'budi@example.test',
                'password' => bcrypt('password'),
                'no_hp' => '081234567890',
                'verifikasi_identitas' => 'NIK',
                'role' => 'WARGA',
                'id_wilayah' => $kel?->id,
                'aktif' => true,
            ]
        );

        User::firstOrCreate(
            ['nik' => '3471000000000002'],
            [
                'tenant_id' => $tenant->id,
                'name' => 'Sri Operator Kelurahan',
                'email' => 'sri@example.test',
                'password' => bcrypt('password'),
                'no_hp' => '081234567891',
                'verifikasi_identitas' => 'NIK',
                'role' => 'OP_KELURAHAN',
                'id_wilayah' => $kel?->id,
                'aktif' => true,
            ]
        );

        User::firstOrCreate(
            ['nik' => '3471000000000003'],
            [
                'tenant_id' => $tenant->id,
                'name' => 'Andi Bappeda',
                'email' => 'andi@example.test',
                'password' => bcrypt('password'),
                'no_hp' => '081234567892',
                'verifikasi_identitas' => 'NIK',
                'role' => 'BAPPEDA',
                'aktif' => true,
            ]
        );
    }
}