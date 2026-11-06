<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Karena menggunakan PostGIS/pgvector, kita gunakan Raw SQL untuk tipe vector
        DB::statement('ALTER TABLE usulan ADD COLUMN embedding_vector vector(768) NULL');
        DB::statement('ALTER TABLE usulan ADD COLUMN embedding_model VARCHAR(255) NULL');
        DB::statement('ALTER TABLE usulan ADD COLUMN embedding_updated_at TIMESTAMP NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE usulan DROP COLUMN embedding_vector');
        DB::statement('ALTER TABLE usulan DROP COLUMN embedding_model');
        DB::statement('ALTER TABLE usulan DROP COLUMN embedding_updated_at');
    }
};
