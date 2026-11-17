<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('konsep_kampung', function (Blueprint $table) {
            if (!Schema::hasColumn('konsep_kampung', 'id_wilayah_kampung')) {
                $table->unsignedBigInteger('id_wilayah_kampung')->nullable()->after('nama_kampung');
            }
        });
    }

    public function down(): void
    {
        Schema::table('konsep_kampung', function (Blueprint $table) {
            if (Schema::hasColumn('konsep_kampung', 'id_wilayah_kampung')) {
                $table->dropColumn('id_wilayah_kampung');
            }
        });
    }
};