<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // PostgreSQL: ALTER TYPE varchar → text tanpa rewrite tabel (instant)
        DB::statement('ALTER TABLE item_kamus_usulan ALTER COLUMN kode_konsep TYPE TEXT');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE item_kamus_usulan ALTER COLUMN kode_konsep TYPE VARCHAR(255)');
    }
};