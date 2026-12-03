<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sektoral_dataset', function (Blueprint $table) {
            $table->string('sumber_keterangan_default')->nullable()->after('sumber');
        });
    }

    public function down(): void
    {
        Schema::table('sektoral_dataset', function (Blueprint $table) {
            $table->dropColumn('sumber_keterangan_default');
        });
    }
};