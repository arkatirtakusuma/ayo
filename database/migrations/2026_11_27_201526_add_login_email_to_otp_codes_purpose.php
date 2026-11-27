<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Hapus constraint purpose lama
        DB::statement('ALTER TABLE otp_codes DROP CONSTRAINT IF EXISTS otp_codes_purpose_check;');
        
        // 2. Tambahkan constraint baru yang menerima semua value dari Enum PurposeOtp
        DB::statement("ALTER TABLE otp_codes ADD CONSTRAINT otp_codes_purpose_check CHECK (purpose IN ('LOGIN_NIK', 'LOGIN_HP', 'LOGIN_EMAIL', 'REGISTER', 'VERIFIKASI'));");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE otp_codes DROP CONSTRAINT IF EXISTS otp_codes_purpose_check;');
        DB::statement("ALTER TABLE otp_codes ADD CONSTRAINT otp_codes_purpose_check CHECK (purpose IN ('LOGIN_NIK', 'LOGIN_HP', 'REGISTER', 'VERIFIKASI'));");
    }
};