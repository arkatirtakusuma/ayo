<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // 1. Drop constraint lama yang salah scope
        DB::statement('ALTER TABLE item_kamus_usulan DROP CONSTRAINT IF EXISTS item_kamus_usulan_kode_ayo_unique');

        // 2. Cek duplikasi dulu — kalau ada, jangan tambah constraint (akan error)
        $duplikat = DB::select("
            SELECT tenant_id, tahun_kamus, kode, COUNT(*) AS total
            FROM item_kamus_usulan
            WHERE kode IS NOT NULL
            GROUP BY tenant_id, tahun_kamus, kode
            HAVING COUNT(*) > 1
        ");

        if (count($duplikat) > 0) {
            $pesan = "Ditemukan " . count($duplikat) . " kombinasi (tenant_id, tahun_kamus, kode) duplikat:\n";
            foreach (array_slice($duplikat, 0, 10) as $d) {
                $pesan .= "  tenant={$d->tenant_id} | tahun={$d->tahun_kamus} | kode={$d->kode} | {$d->total}x\n";
            }
            $pesan .= "Bersihkan duplikat dulu, lalu jalankan ulang migration ini.";
            throw new \RuntimeException($pesan);
        }

        // 3. Buat constraint baru dengan scope yang benar
        DB::statement('ALTER TABLE item_kamus_usulan ADD CONSTRAINT item_kamus_usulan_tenant_tahun_kode_unique UNIQUE (tenant_id, tahun_kamus, kode)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE item_kamus_usulan DROP CONSTRAINT IF EXISTS item_kamus_usulan_tenant_tahun_kode_unique');
        DB::statement('ALTER TABLE item_kamus_usulan ADD CONSTRAINT item_kamus_usulan_kode_ayo_unique UNIQUE (kode)');
    }
};