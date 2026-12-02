<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sektoral_opd', function (Blueprint $table) {
            // Safety net agar tidak ada duplikat OPD dari API
            $table->unique(['tenant_id', 'id_api_satudata'], 'sektoral_opd_api_unique');
        });
    }

    public function down(): void
    {
        Schema::table('sektoral_opd', function (Blueprint $table) {
            $table->dropUnique('sektoral_opd_api_unique');
        });
    }
};