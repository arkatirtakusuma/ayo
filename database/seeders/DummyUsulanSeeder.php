<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Tenant;
use App\Models\User;
use App\Models\ItemKamusUsulan;
use App\Models\Wilayah;
use App\Models\Usulan;
use Illuminate\Support\Facades\DB;

class DummyUsulanSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Cari Warga dulu (bypass tenant scope)
        $warga = User::withoutGlobalScopes()->where('role', 'WARGA')->first();
        
        if (!$warga) {
            $this->command->error("Tidak ada User role WARGA di database.");
            return;
        }

        // 2. Bind tenant berdasarkan warga tersebut
        $tenant = Tenant::find($warga->tenant_id);
        app()->instance('tenant', $tenant);

        $this->command->info("Menggunakan Tenant: {$tenant->nama_pemda}");

        // 3. Ambil data pendukung di tenant yang sama
        $item = ItemKamusUsulan::where('tenant_id', $tenant->id)->first();
        $wilayah = Wilayah::where('tenant_id', $tenant->id)->where('level', 'KELURAHAN')->first();

        if (!$item || !$wilayah) {
            $this->command->error("Gagal: Item Kamus atau Wilayah tidak ditemukan di tenant {$tenant->nama_pemda}.");
            return;
        }

        $coords = [
            ["lng" => 110.3695, "lat" => -7.7956, "nama" => "Titik Nol KM"],
            ["lng" => 110.3655, "lat" => -7.7925, "nama" => "Malioboro"],
            ["lng" => 110.3750, "lat" => -7.7900, "nama" => "Kotabaru"]
        ];

        foreach ($coords as $i => $c) {
            Usulan::create([
                "tenant_id" => $tenant->id,
                "kode_ayo" => "AYO-DUMMY-" . ($i+1) . "-" . time(),
                "tahun_siklus" => tahun_siklus_aktif(),
                "id_warga" => $warga->id,
                "id_wilayah" => $wilayah->id,
                "sumber_usulan" => "WARGA",
                "id_item_kamus" => $item->id,
                "id_kategori_item" => $item->id_kategori_item,
                "nama_item_snapshot" => $item->nama_item,
                "permasalahan" => "Perbaikan sarana di area " . $c["nama"],
                "manfaat" => "Meningkatkan kenyamanan warga sekitar.",
                "status" => "USULAN_BARU",
                "lokasi_pekerjaan" => DB::raw("ST_GeomFromText('POINT({$c['lng']} {$c['lat']})', 4326)"),
                "lokasi_pelapor" => DB::raw("ST_GeomFromText('POINT({$c['lng']} {$c['lat']})', 4326)"),
            ]);
        }

        $this->command->info("3 Data dummy usulan berhasil dibuat untuk Tenant {$tenant->nama_pemda}!");
    }
}