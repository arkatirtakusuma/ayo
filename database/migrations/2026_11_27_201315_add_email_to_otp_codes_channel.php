<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Hapus constraint lama (khusus PostgreSQL)
        DB::statement('ALTER TABLE otp_codes DROP CONSTRAINT IF EXISTS otp_codes_channel_check;');
        
        // 2. Tambahkan constraint baru yang menerima NIK, HP, dan EMAIL
        DB::statement("ALTER TABLE otp_codes ADD CONSTRAINT otp_codes_channel_check CHECK (channel IN ('NIK', 'HP', 'EMAIL'));");
    }

    public function down(): void
    {
        // Rollback: kembalikan ke constraint awal
        DB::statement('ALTER TABLE otp_codes DROP CONSTRAINT IF EXISTS otp_codes_channel_check;');
        DB::statement("ALTER TABLE otp_codes ADD CONSTRAINT otp_codes_channel_check CHECK (channel IN ('NIK', 'HP'));");
    }
};