<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sektoral_nilai', function (Blueprint $table) {
            $table->timestamp('di_override_at')->nullable();
        });

        Schema::table('sektoral_indikator', function (Blueprint $table) {
            $table->timestamp('di_override_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sektoral_nilai', function (Blueprint $table) {
            $table->dropColumn('di_override_at');
        });

        Schema::table('sektoral_indikator', function (Blueprint $table) {
            $table->dropColumn('di_override_at');
        });
    }
};