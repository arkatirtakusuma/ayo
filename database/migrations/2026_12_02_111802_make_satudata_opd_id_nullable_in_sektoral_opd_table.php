<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // sektoral_opd: kolom lama satudata_opd_id (bigInteger) dibuat nullable
        // karena API Satu Data mengembalikan hash string (id_api_satudata),
        // dan OPD baru dari API (contoh: ATR/BPN) tidak punya ID integer lokal.
        Schema::table('sektoral_opd', function (Blueprint $table) {
            $table->bigInteger('satudata_opd_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Catatan: nullability satudata_opd_id TIDAK di-reverse ke NOT NULL,
        // untuk menghindari error jika sudah ada data OPD baru dengan nilai NULL.
        // Konsisten dengan pola fix_sektoral_schema_v2 untuk satudata_dataset_id.
    }
};