<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ubah tipe data di tabel konsep_kelurahan
        Schema::table('konsep_kelurahan', function (Blueprint $table) {
            if (Schema::hasColumn('konsep_kelurahan', 'tema_utama')) {
                $table->text('tema_utama')->nullable()->change();
            }
            if (Schema::hasColumn('konsep_kelurahan', 'lokasi_prioritas_utama')) {
                $table->text('lokasi_prioritas_utama')->nullable()->change();
            }
        });

        // Ubah tipe data di tabel konsep_kampung (jika ada)
        if (Schema::hasTable('konsep_kampung')) {
            Schema::table('konsep_kampung', function (Blueprint $table) {
                if (Schema::hasColumn('konsep_kampung', 'tema_utama')) {
                    $table->text('tema_utama')->nullable()->change();
                }
                if (Schema::hasColumn('konsep_kampung', 'lokasi_prioritas_utama')) {
                    $table->text('lokasi_prioritas_utama')->nullable()->change();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('konsep_kelurahan', function (Blueprint $table) {
            if (Schema::hasColumn('konsep_kelurahan', 'tema_utama')) {
                $table->string('tema_utama', 255)->nullable()->change();
            }
            if (Schema::hasColumn('konsep_kelurahan', 'lokasi_prioritas_utama')) {
                $table->string('lokasi_prioritas_utama', 255)->nullable()->change();
            }
        });
    }
};