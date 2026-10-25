<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wilayah_batas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('id_wilayah')->constrained('wilayah')->cascadeOnDelete();

            $table->string('versi', 50)->default('2024');  // "2024", "Kepmendagri 2024"
            $table->string('sumber', 100)->nullable();     // BAPPEDA, DUKCAPIL, OSM, LAINNYA
            $table->text('catatan')->nullable();
            $table->boolean('aktif')->default(true);

            $table->timestamps();

            $table->index(['tenant_id', 'id_wilayah', 'aktif']);
        });

        // Kolom polygon via raw SQL (tipe geography MULTIPOLYGON)
        DB::statement(
            'ALTER TABLE wilayah_batas
             ADD COLUMN geom geography(MULTIPOLYGON, 4326) NULL'
        );

        // GIST index untuk query spasial cepat
        DB::statement(
            'CREATE INDEX wilayah_batas_geom_gist
             ON wilayah_batas USING GIST (geom)'
        );

        // Satu wilayah hanya boleh punya satu batas aktif per versi
        DB::statement(
            "CREATE UNIQUE INDEX wilayah_batas_aktif_unique
             ON wilayah_batas (tenant_id, id_wilayah, versi)
             WHERE aktif = TRUE"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('wilayah_batas');
    }
};