<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usulan', function (Blueprint $table) {
            if (!Schema::hasColumn('usulan', 'id_kampung')) {
                $table->unsignedBigInteger('id_kampung')->nullable()->after('id_wilayah');
            }
        });
    }

    public function down(): void
    {
        Schema::table('usulan', function (Blueprint $table) {
            if (Schema::hasColumn('usulan', 'id_kampung')) {
                $table->dropColumn('id_kampung');
            }
        });
    }
};