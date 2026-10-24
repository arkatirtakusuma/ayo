<?php

namespace Database\Seeders;

use App\Models\Skpd;
use App\Models\Tenant;

class SkpdSeeder extends BaseTenantSeeder
{
    public function run(): void
    {
        $tenant = Tenant::where('kode_tenant', 'YOG')->firstOrFail();
        app()->instance('tenant', $tenant);

        $data = [
            ['kode' => 'DK', 'nama' => 'Dinas Kesehatan', 'singkatan' => 'Dinkes'],
            ['kode' => 'DPUPKP', 'nama' => 'Dinas Pekerjaan Umum Perumahan dan Kawasan Permukiman', 'singkatan' => 'DPUPKP'],
            ['kode' => 'DLH', 'nama' => 'Dinas Lingkungan Hidup', 'singkatan' => 'DLH'],
            ['kode' => 'DISHUB', 'nama' => 'Dinas Perhubungan', 'singkatan' => 'Dishub'],
            ['kode' => 'DINSOS', 'nama' => 'Dinas Sosial Tenaga Kerja dan Transmigrasi', 'singkatan' => 'Dinsosnakertrans'],
            ['kode' => 'DP3AP2KB', 'nama' => 'Dinas Pemberdayaan Perempuan Perlindungan Anak dan Pengendalian Penduduk dan Keluarga Berencana', 'singkatan' => 'DP3AP2KB'],
            ['kode' => 'DISDIKPORA', 'nama' => 'Dinas Pendidikan Pemuda dan Olahraga', 'singkatan' => 'Disdikpora'],
            ['kode' => 'DISPAR', 'nama' => 'Dinas Pariwisata', 'singkatan' => 'Dispar'],
            ['kode' => 'DISDAG', 'nama' => 'Dinas Perdagangan', 'singkatan' => 'Disdag'],
            ['kode' => 'DISPERINKOPUKM', 'nama' => 'Dinas Perindustrian Koperasi Usaha Kecil dan Menengah', 'singkatan' => 'Disperinkopukm'],
            ['kode' => 'DPP', 'nama' => 'Dinas Pertanian dan Pangan', 'singkatan' => 'DPP'],
            ['kode' => 'DISKOMINFOSAN', 'nama' => 'Dinas Komunikasi Informatika dan Persandian', 'singkatan' => 'Diskominfosan'],
            ['kode' => 'BPBD', 'nama' => 'Badan Penanggulangan Bencana Daerah', 'singkatan' => 'BPBD'],
            ['kode' => 'DAMKAR', 'nama' => 'Dinas Pemadam Kebakaran dan Penyelamatan', 'singkatan' => 'Damkar'],
            ['kode' => 'SATPOLPP', 'nama' => 'Satuan Polisi Pamong Praja', 'singkatan' => 'Satpol PP'],
            ['kode' => 'DINPERTARU', 'nama' => 'Dinas Pertanahan dan Tata Ruang', 'singkatan' => 'Dinpertaru'],
            ['kode' => 'DPK', 'nama' => 'Dinas Perpustakaan dan Kearsipan', 'singkatan' => 'DPK'],
            ['kode' => 'BAPPEDA', 'nama' => 'Badan Perencanaan Pembangunan Daerah', 'singkatan' => 'Bappeda'],
            ['kode' => 'BAGDA', 'nama' => 'Bagian Pemerintahan Daerah', 'singkatan' => 'Bagda'],
            ['kode' => 'KEC_TEGALREJO', 'nama' => 'Kecamatan Tegalrejo', 'singkatan' => 'Kec. Tegalrejo'],
        ];

        foreach ($data as $skpd) {
            Skpd::firstOrCreate(
                ['kode' => $skpd['kode']],
                array_merge($skpd, ['tenant_id' => $tenant->id])
            );
        }
    }
}