<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kolom vector(768) memakai tipe pgvector — tidak bisa pakai Schema builder
        // (butuh raw SQL). Menggunakan ADD COLUMN IF NOT EXISTS agar aman kalau sudah ada.
        DB::statement('ALTER TABLE sektoral_dataset ADD COLUMN IF NOT EXISTS embedding_vector vector(768) NULL');
        DB::statement('ALTER TABLE kategori_item ADD COLUMN IF NOT EXISTS embedding_vector vector(768) NULL');

        // Metadata embedding (schema builder karena tipe standar)
        Schema::table('sektoral_dataset', function (Blueprint $table) {
            if (!Schema::hasColumn('sektoral_dataset', 'embedding_model')) {
                $table->string('embedding_model', 50)->nullable()->after('embedding_vector');
            }
            if (!Schema::hasColumn('sektoral_dataset', 'embedding_updated_at')) {
                $table->timestamp('embedding_updated_at')->nullable()->after('embedding_model');
            }
        });

        Schema::table('kategori_item', function (Blueprint $table) {
            if (!Schema::hasColumn('kategori_item', 'embedding_model')) {
                $table->string('embedding_model', 50)->nullable()->after('embedding_vector');
            }
            if (!Schema::hasColumn('kategori_item', 'embedding_updated_at')) {
                $table->timestamp('embedding_updated_at')->nullable()->after('embedding_model');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sektoral_dataset', function (Blueprint $table) {
            $table->dropColumn(['embedding_model', 'embedding_updated_at']);
        });
        Schema::table('kategori_item', function (Blueprint $table) {
            $table->dropColumn(['embedding_model', 'embedding_updated_at']);
        });
        DB::statement('ALTER TABLE sektoral_dataset DROP COLUMN IF EXISTS embedding_vector');
        DB::statement('ALTER TABLE kategori_item DROP COLUMN IF EXISTS embedding_vector');
    }
};