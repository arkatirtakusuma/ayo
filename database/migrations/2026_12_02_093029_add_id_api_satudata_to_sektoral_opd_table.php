<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sektoral_opd', function (Blueprint $table) {
            // Menambahkan kolom id_api_satudata bertipe string (bisa menampung hash panjang)
            $table->string('id_api_satudata')->nullable()->after('nama');
        });
    }

    public function down(): void
    {
        Schema::table('sektoral_opd', function (Blueprint $table) {
            $table->dropColumn('id_api_satudata');
        });
    }
};