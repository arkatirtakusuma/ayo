<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // PostgreSQL: ubah kategori dari varchar(255) ke text (unlimited)
        DB::statement('ALTER TABLE sektoral_nilai ALTER COLUMN kategori TYPE TEXT');

        // Proaktif: sektoral_indikator.nama juga bisa panjang (dari dataset API)
        DB::statement('ALTER TABLE sektoral_indikator ALTER COLUMN nama TYPE TEXT');

        // Proaktif: sumber_keterangan juga bisa panjang
        DB::statement('ALTER TABLE sektoral_nilai ALTER COLUMN sumber_keterangan TYPE TEXT');
        DB::statement('ALTER TABLE sektoral_indikator ALTER COLUMN sumber_keterangan TYPE TEXT');
    }

    public function down(): void
    {
        // Down tidak mengembalikan ke varchar(255) karena bisa merusak data yang sudah panjang.
        // Jika ingin rollback penuh, lakukan manual.
    }
};