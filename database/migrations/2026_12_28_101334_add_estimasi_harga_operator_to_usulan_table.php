<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usulan', function (Blueprint $table) {
            $table->bigInteger('estimasi_harga_operator')
                ->nullable()
                ->after('estimasi_harga_warga');
        });
    }

    public function down(): void
    {
        Schema::table('usulan', function (Blueprint $table) {
            $table->dropColumn('estimasi_harga_operator');
        });
    }
};
