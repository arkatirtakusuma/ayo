<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Hapus constraint lama
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');

        // 2. Buat constraint baru dengan daftar role yang sudah diperbarui
        DB::statement("
            ALTER TABLE users 
            ADD CONSTRAINT users_role_check 
            CHECK (role IN ('ADMIN', 'BAPPEDA', 'OP_KECAMATAN', 'OP_KELURAHAN', 'OP_SKPD', 'WARGA', 'EKSEKUTIF', 'DPR'))
        ");
    }

    public function down(): void
    {
        // Kembalikan ke constraint lama (tanpa EKSEKUTIF & DPR)
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
        DB::statement("
            ALTER TABLE users 
            ADD CONSTRAINT users_role_check 
            CHECK (role IN ('ADMIN', 'BAPPEDA', 'OP_KECAMATAN', 'OP_KELURAHAN', 'OP_SKPD', 'WARGA'))
        ");
    }
};