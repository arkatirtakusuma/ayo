<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Wilayah;
use App\Models\Usulan;
use App\Models\ItemKamusUsulan;
use Illuminate\Support\Facades\DB;

class DummyKarangwaruSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Cari operator kelurahan yang login (untuk mendapatkan tenant_id yang benar)
        $op = User::withoutGlobalScopes()->where('email', 'op@test.local')->first();
        
        if (!$op) {
            $this->command->error("User op@test.local tidak ditemukan.");
            return;
        }

        $tenant = Tenant::find($op->tenant_id);
        app()->instance('tenant', $tenant);

        // 2. Cari wilayah Karangwaru
        $karangwaru = Wilayah::where('nama', 'ilike', '%Karangwaru%')->first();
        if (!$karangwaru) {
            $this->command->error("Wilayah Karangwaru tidak ditemukan.");
            return;
        }

        // 3. Cari user warga di tenant ini
        $warga = User::where('role', 'WARGA')->first();
        if (!$warga) {
            $this->command->error("User Warga tidak ditemukan.");
            return;
        }

        // 4. Ambil 3 item kamus dengan kategori berbeda (jika ada)
        $items = ItemKamusUsulan::where('tenant_id', $tenant->id)->take(3)->get();
        if ($items->isEmpty()) {
            $this->command->error("Item Kamus kosong.");
            return;
        }

        // Koordinat sekitar Karangwaru
        $coords = [
            ["lng" => 110.3695, "lat" => -7.7956],
            ["lng" => 110.3655, "lat" => -7.7925],
            ["lng" => 110.3750, "lat" => -7.7900]
        ];

        foreach ($coords as $i => $c) {
            $item = $items[$i] ?? $items->first();
            Usulan::create([
                "tenant_id" => $tenant->id,
                "kode_ayo" => "AYO-KRW-" . ($i+1) . "-" . time(),
                "tahun_siklus" => tahun_siklus_aktif(),
                "id_warga" => $warga->id,
                "id_wilayah" => $karangwaru->id,
                "sumber_usulan" => "WARGA",
                "id_item_kamus" => $item->id,
                "id_kategori_item" => $item->id_kategori_item, 
                "nama_item_snapshot" => $item->nama_item,
                "permasalahan" => "Usulan Karangwaru " . ($i+1),
                "manfaat" => "Manfaat Karangwaru.",
                "status" => "USULAN_BARU",
                "lokasi_pekerjaan" => DB::raw("ST_GeomFromText('POINT({$c['lng']} {$c['lat']})', 4326)"),
                "lokasi_pelapor" => DB::raw("ST_GeomFromText('POINT({$c['lng']} {$c['lat']})', 4326)"),
            ]);
        }

        $this->command->info("3 Data dummy Karangwaru berhasil dibuat!");
    }
}