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
        Schema::table('wilayah', function (Blueprint $table) {
            if (Schema::hasColumn('wilayah', 'is_aktif')) {
                $table->dropColumn('is_aktif');
            }
        });
        Schema::table('skpd', function (Blueprint $table) {
            if (Schema::hasColumn('skpd', 'is_aktif')) {
                $table->dropColumn('is_aktif');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {}
};
