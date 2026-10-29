<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wilayah', function (Blueprint $table) {
            if (!Schema::hasColumn('wilayah', 'is_aktif')) {
                $table->boolean('is_aktif')->default(true)->after('id_induk');
            }
        });

        Schema::table('skpd', function (Blueprint $table) {
            if (!Schema::hasColumn('skpd', 'is_aktif')) {
                $table->boolean('is_aktif')->default(true)->after('nama');
            }
        });
    }

    public function down(): void
    {
        Schema::table('wilayah', function (Blueprint $table) {
            $table->dropColumn('is_aktif');
        });
        Schema::table('skpd', function (Blueprint $table) {
            $table->dropColumn('is_aktif');
        });
    }
};