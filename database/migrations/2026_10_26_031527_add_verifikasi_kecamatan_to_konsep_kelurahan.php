<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Drop CHECK constraint lama pada status
        DB::statement('ALTER TABLE konsep_kelurahan DROP CONSTRAINT IF EXISTS konsep_kelurahan_status_check');

        // 2. Tambah kolom verifikasi kecamatan
        Schema::table('konsep_kelurahan', function (Blueprint $table) {
            $table->foreignId('diverifikasi_kecamatan_oleh')->nullable()
                ->after('disepakati_forum_pada')
                ->constrained('users')->nullOnDelete();

            $table->timestamp('diverifikasi_kecamatan_pada')->nullable()
                ->after('diverifikasi_kecamatan_oleh');

            $table->text('catatan_verifikasi_kecamatan')->nullable()
                ->after('diverifikasi_kecamatan_pada');
        });

        // 3. Update CHECK constraint dengan nilai baru
        DB::statement("
            ALTER TABLE konsep_kelurahan
            ADD CONSTRAINT konsep_kelurahan_status_check
            CHECK (status::text = ANY (ARRAY[
                'DRAFT',
                'DISEPAKATI_FORUM',
                'DIVERIFIKASI_KECAMATAN',
                'DIVERIFIKASI_BAPPEDA',
                'DITOLAK'
            ]))
        ");
    }

    public function down(): void
    {
        Schema::table('konsep_kelurahan', function (Blueprint $table) {
            $table->dropForeign(['diverifikasi_kecamatan_oleh']);
            $table->dropColumn([
                'diverifikasi_kecamatan_oleh',
                'diverifikasi_kecamatan_pada',
                'catatan_verifikasi_kecamatan',
            ]);
        });

        DB::statement('ALTER TABLE konsep_kelurahan DROP CONSTRAINT IF EXISTS konsep_kelurahan_status_check');
        DB::statement("
            ALTER TABLE konsep_kelurahan
            ADD CONSTRAINT konsep_kelurahan_status_check
            CHECK (status::text = ANY (ARRAY[
                'DRAFT', 'DISEPAKATI_FORUM', 'DIVERIFIKASI_BAPPEDA', 'DITOLAK'
            ]))
        ");
    }
};