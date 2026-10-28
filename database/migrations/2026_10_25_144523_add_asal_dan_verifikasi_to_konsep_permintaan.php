<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('konsep_permintaan_perbaikan', function (Blueprint $table) {
            $table->enum('asal_permintaan', ['KECAMATAN', 'BAPPEDA'])
                ->default('KECAMATAN')
                ->after('jenis');
            $table->foreignId('diverifikasi_oleh')->nullable()
                ->after('selesai_pada')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable()->after('diverifikasi_oleh');
            $table->text('catatan_verifikasi')->nullable()->after('diverifikasi_pada');
        });
    }
    
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('konsep_permintaan', function (Blueprint $table) {
            //
        });
    }
};
