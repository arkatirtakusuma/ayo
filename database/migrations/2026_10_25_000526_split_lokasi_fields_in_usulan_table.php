<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ===== 1. Rename kolom geotag lama → lokasi_pelapor =====
        DB::statement('ALTER TABLE usulan RENAME COLUMN lokasi_usulan TO lokasi_pelapor');

        Schema::table('usulan', function (Blueprint $table) {
            $table->renameColumn('lokasi_akurasi_meter', 'lokasi_pelapor_akurasi_meter');
            $table->renameColumn('lokasi_sumber', 'lokasi_pelapor_sumber');
            $table->renameColumn('lokasi_diambil_pada', 'lokasi_pelapor_diambil_pada');
            $table->renameColumn('lokasi_teks', 'lokasi_pekerjaan_teks');
        });

        // Rename index GIST lama
        DB::statement('ALTER INDEX usulan_lokasi_gist RENAME TO usulan_lokasi_pelapor_gist');

        // ===== 2. Tambah kolom lokasi_pekerjaan =====
        DB::statement(
            'ALTER TABLE usulan
             ADD COLUMN lokasi_pekerjaan geography(POINT, 4326) NULL'
        );

        DB::statement(
            'CREATE INDEX usulan_lokasi_pekerjaan_gist
             ON usulan USING GIST (lokasi_pekerjaan)'
        );

        Schema::table('usulan', function (Blueprint $table) {
            $table->string('lokasi_pekerjaan_sumber', 30)
                ->default('TIDAK_TERSEDIA')
                ->after('lokasi_pekerjaan_teks');

            $table->foreignId('lokasi_pekerjaan_diverifikasi_oleh')
                ->nullable()
                ->after('lokasi_dalam_wilayah')
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('lokasi_pekerjaan_diverifikasi_pada')
                ->nullable()
                ->after('lokasi_pekerjaan_diverifikasi_oleh');
        });
    }

    public function down(): void
    {
        Schema::table('usulan', function (Blueprint $table) {
            $table->dropForeign(['lokasi_pekerjaan_diverifikasi_oleh']);
            $table->dropColumn([
                'lokasi_pekerjaan_sumber',
                'lokasi_pekerjaan_diverifikasi_oleh',
                'lokasi_pekerjaan_diverifikasi_pada',
            ]);
        });

        DB::statement('DROP INDEX IF EXISTS usulan_lokasi_pekerjaan_gist');
        DB::statement('ALTER TABLE usulan DROP COLUMN lokasi_pekerjaan');

        DB::statement('ALTER INDEX usulan_lokasi_pelapor_gist RENAME TO usulan_lokasi_gist');

        Schema::table('usulan', function (Blueprint $table) {
            $table->renameColumn('lokasi_pelapor_akurasi_meter', 'lokasi_akurasi_meter');
            $table->renameColumn('lokasi_pelapor_sumber', 'lokasi_sumber');
            $table->renameColumn('lokasi_pelapor_diambil_pada', 'lokasi_diambil_pada');
            $table->renameColumn('lokasi_pekerjaan_teks', 'lokasi_teks');
        });

        DB::statement('ALTER TABLE usulan RENAME COLUMN lokasi_pelapor TO lokasi_usulan');
    }
};