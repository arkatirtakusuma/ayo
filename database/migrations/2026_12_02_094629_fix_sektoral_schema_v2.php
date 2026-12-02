<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. sektoral_dataset: kolom lama satudata_dataset_id (integer) dibuat nullable
        //    karena API Satu Data mengembalikan hash string, bukan angka.
        Schema::table('sektoral_dataset', function (Blueprint $table) {
            $table->bigInteger('satudata_dataset_id')->nullable()->change();
        });

        // 2. sektoral_dataset: unique (tenant_id, id_api_satudata) agar updateOrCreate
        //    pada SyncSatuData aman dan tidak menghasilkan duplikat.
        Schema::table('sektoral_dataset', function (Blueprint $table) {
            $table->unique(['tenant_id', 'id_api_satudata'], 'sektoral_dataset_api_unique');
        });

        // 3. sektoral_sync_log: tambah kolom selesai_pada untuk mencatat durasi sync.
        Schema::table('sektoral_sync_log', function (Blueprint $table) {
            $table->timestamp('selesai_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sektoral_sync_log', function (Blueprint $table) {
            $table->dropColumn('selesai_pada');
        });

        Schema::table('sektoral_dataset', function (Blueprint $table) {
            $table->dropUnique('sektoral_dataset_api_unique');
        });

        // Catatan: nullability satudata_dataset_id TIDAK di-reverse ke NOT NULL,
        // untuk menghindari error jika sudah ada data dengan nilai NULL.
    }
};