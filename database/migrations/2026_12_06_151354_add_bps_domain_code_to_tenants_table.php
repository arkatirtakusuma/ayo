<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            // Kode domain BPS, contoh: '3471' untuk Kota Yogyakarta
            $table->string('bps_domain_code', 10)->nullable()->after('kode_tenant');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('bps_domain_code');
        });
    }
};