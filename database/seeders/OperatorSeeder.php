<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Wilayah;

class OperatorSeeder extends BaseTenantSeeder
{
    public function run(): void
    {
        $tenant = $this->bindTenant();
        $kel = Wilayah::where('level', 'KELURAHAN')->first();

        $users = [
            ['nik' => '3471000000000100', 'name' => 'Sri Wulandari', 'email' => 'op@test.local', 'role' => 'OP_KELURAHAN', 'id_wilayah' => $kel?->id],
            ['nik' => '3471000000000101', 'name' => 'Budi Kecamatan', 'email' => 'kec@test.local', 'role' => 'OP_KECAMATAN'],
            ['nik' => '3471000000000102', 'name' => 'Andi Bappeda', 'email' => 'bappeda@test.local', 'role' => 'BAPPEDA'],
        ];

        foreach ($users as $u) {
            User::updateOrCreate(
                ['email' => $u['email']],
                array_merge($u, [
                    'tenant_id' => $tenant->id,
                    'password' => bcrypt('password123'),
                    'verifikasi_identitas' => 'NIK',
                    'aktif' => true,
                ])
            );
        }
    }
}