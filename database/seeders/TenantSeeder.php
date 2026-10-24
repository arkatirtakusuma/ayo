<?php

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Seeder;

class TenantSeeder extends Seeder
{
    public function run(): void
    {
        Tenant::truncate();   // hapus semua tenant dulu
        
        Tenant::firstOrCreate(
            ['kode_tenant' => 'YOG'],
            [
                'nama_pemda' => 'Pemerintah Kota Yogyakarta',
                'domain' => 'ayo.jogjakota.go.id',
                'label_wilayah' => 'Kemantren',
                'label_wilayah_induk' => 'Kota',
                'versi_kepmendagri' => '900.1.15.5-3406/2024',
            ]
        );

        Tenant::firstOrCreate(
            ['kode_tenant' => 'SLM'],
            [
                'nama_pemda' => 'Pemerintah Kabupaten Sleman',
                'domain' => 'ayo.slemankab.go.id',
                'label_wilayah' => 'Kapanewon',
                'label_wilayah_induk' => 'Kabupaten',
                'versi_kepmendagri' => '900.1.15.5-3406/2024',
            ]
        );
    }
}