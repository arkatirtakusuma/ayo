<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Longgarkan NOT NULL pada sektoral_opd_id supaya Dataset Lokal lintas-OPD bisa disimpan (sektoral_opd_id = NULL).
        // Tidak menyentuh FK constraint sektoral_dataset_sektoral_opd_id_foreign — FK tetap utuh.
        DB::statement('ALTER TABLE sektoral_dataset ALTER COLUMN sektoral_opd_id DROP NOT NULL');
    }

    public function down(): void
    {
        // PERHATIAN: rollback ini AKAN GAGAL jika masih ada baris dataset dengan sektoral_opd_id = NULL
        // (yaitu Dataset Lokal buatan Bappeda). Hapus dulu semua dataset sumber='LOKAL' sebelum rollback.
        DB::statement('ALTER TABLE sektoral_dataset ALTER COLUMN sektoral_opd_id SET NOT NULL');
    }
};