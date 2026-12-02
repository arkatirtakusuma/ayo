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
        // Derive tenant dari wilayah (bukan Tenant::first())
        $firstWilayah = Wilayah::withoutGlobalScopes()
            ->where('level', 'KECAMATAN')
            ->first();

        if (!$firstWilayah) {
            $this->command->error('❌ Tidak ada wilayah KECAMATAN. Isi master wilayah dulu.');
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

        $opds = [
            ['satudata_opd_id' => 1, 'nama' => 'Badan Pusat Statistik Kota Yogyakarta', 'is_prioritas' => true],
            ['satudata_opd_id' => 2, 'nama' => 'Bappeda Kota Yogyakarta', 'is_prioritas' => true],
            ['satudata_opd_id' => 3, 'nama' => 'Dinas Sosial Kota Yogyakarta', 'is_prioritas' => true],
        ];

        foreach ($opds as $opd) {
            SektoralOpd::updateOrCreate(
                ['tenant_id' => $tenant->id, 'satudata_opd_id' => $opd['satudata_opd_id']],
                array_merge($opd, ['tenant_id' => $tenant->id, 'diambil_pada' => now()])
            );
        }

        $this->command->info('✅ SektoralOpdSeeder: ' . count($opds) . ' OPD dibuat.');
    }
}