<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Hapus check constraint lama (khusus PostgreSQL)
        // Default nama constraint yang dibuat Laravel adalah {table}_{column}_check
        DB::statement('ALTER TABLE wilayah DROP CONSTRAINT IF EXISTS wilayah_level_check;');
        
        // 2. Ubah tipe data kolom level menjadi string (varchar) bebas
        DB::statement('ALTER TABLE wilayah ALTER COLUMN level TYPE varchar(20);');
    }

    public function down(): void
    {
        // Kembalikan ke enum jika di-rollback
        DB::statement("ALTER TABLE wilayah ALTER COLUMN level TYPE varchar(20);");
        DB::statement("ALTER TABLE wilayah ADD CONSTRAINT wilayah_level_check CHECK (level IN ('KELURAHAN', 'KECAMATAN'));");
    }
};