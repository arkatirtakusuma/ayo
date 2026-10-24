<?php

namespace Database\Seeders;

use App\Models\ItemKamusUsulan;
use App\Models\ItemKriteriaKewenangan;
use App\Models\KategoriItem;
use App\Models\KonfigurasiNotifikasi;
use App\Models\KonfigurasiSiklus;
use App\Models\Skpd;
use App\Models\Tenant;

class KamusMinimalSeeder extends BaseTenantSeeder
{
    public function run(): void
    {
        $tenant = Tenant::where('kode_tenant', 'YOG')->firstOrFail();
        app()->instance('tenant', $tenant);

        // 1. Konfigurasi siklus 2027
        $konf = KonfigurasiSiklus::firstOrCreate(
            ['tahun_siklus' => 2027],
            [
                'tenant_id' => $tenant->id,
                'window_mulai' => '2026-10-01',
                'window_akhir' => '2026-12-31',
                'cut_off_rekap' => '2027-03-10',
                'tanggal_musrenbang_kota' => '2027-03-20',
                'status' => 'AKTIF',
                'berlaku_mulai' => '2026-10-01',
            ]
        );

        KonfigurasiNotifikasi::firstOrCreate(
            ['id_konfigurasi' => $konf->id],
            ['tenant_id' => $tenant->id]
        );

        // 2. Kategori dan item
        $kat = KategoriItem::firstOrCreate(
            ['tahun_kamus' => 2027, 'kode_kategori' => 'PU-022'],
            [
                'tenant_id' => $tenant->id,
                'nama_kategori' => 'Perbaikan Trotoar',
                'status_perubahan' => 'BARU',
            ]
        );

        $item = ItemKamusUsulan::firstOrCreate(
            ['kode_ayo' => 'AYO-YOG-2027-PU-022-000001'],
            [
                'tenant_id' => $tenant->id,
                'tahun_kamus' => 2027,
                'id_kategori_item' => $kat->id,
                'nama_item' => 'Perbaikan/Pemeliharaan Trotoar',
                'harga_satuan_min' => 1500000,
                'harga_satuan_max' => 4000000,
                'satuan' => 'm2',
                'status_perubahan' => 'BARU',
            ]
        );

        // 3. Kriteria kewenangan bertingkat
        ItemKriteriaKewenangan::firstOrCreate(
            ['id_item' => $item->id, 'prioritas' => 1],
            [
                'tenant_id' => $tenant->id,
                'nama_kriteria' => 'Jalan dalam Kepwal 471/2025',
                'kewenangan_hasil' => 'SKPD',
                'id_skpd_pelaksana' => Skpd::where('kode', 'DPUPKP')->first()?->id,
                'tipe_evaluasi' => 'MANUAL',
            ]
        );

        ItemKriteriaKewenangan::firstOrCreate(
            ['id_item' => $item->id, 'prioritas' => 2],
            [
                'tenant_id' => $tenant->id,
                'nama_kriteria' => 'Jalan lingkungan non-aspal',
                'kewenangan_hasil' => 'KECAMATAN',
                'is_default' => true,
                'tipe_evaluasi' => 'MANUAL',
            ]
        );
    }
}