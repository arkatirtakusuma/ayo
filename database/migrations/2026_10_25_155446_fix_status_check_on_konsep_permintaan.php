<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Drop CHECK constraint lama
        DB::statement('ALTER TABLE konsep_permintaan_perbaikan DROP CONSTRAINT IF EXISTS konsep_permintaan_perbaikan_status_check');

        // Ubah kolom ke varchar biasa (tanpa constraint)
        DB::statement('ALTER TABLE konsep_permintaan_perbaikan ALTER COLUMN status TYPE varchar(30)');

        // Tambah CHECK constraint baru dengan semua nilai enum
        DB::statement("
            ALTER TABLE konsep_permintaan_perbaikan
            ADD CONSTRAINT konsep_permintaan_perbaikan_status_check
            CHECK (status::text = ANY (ARRAY[
                'MENUNGGU',
                'SEDANG_DIPERBAIKI',
                'DIPERBAIKI',
                'SELESAI',
                'DIBATALKAN'
            ]))
        ");

        // Set default ke MENUNGGU
        DB::statement("ALTER TABLE konsep_permintaan_perbaikan ALTER COLUMN status SET DEFAULT 'MENUNGGU'");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE konsep_permintaan_perbaikan DROP CONSTRAINT IF EXISTS konsep_permintaan_perbaikan_status_check');

        DB::statement("
            ALTER TABLE konsep_permintaan_perbaikan
            ADD CONSTRAINT konsep_permintaan_perbaikan_status_check
            CHECK (status::text = ANY (ARRAY[
                'MENUNGGU',
                'SEDANG_DIPERBAIKI',
                'SELESAI',
                'DIBATALKAN'
            ]))
        ");
    }
};