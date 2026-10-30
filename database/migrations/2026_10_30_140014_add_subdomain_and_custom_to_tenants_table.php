<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (!Schema::hasColumn('tenants', 'subdomain')) {
                $table->string('subdomain')->unique()->nullable()->after('nama_pemda');
            }
            if (!Schema::hasColumn('tenants', 'welcome_title')) {
                $table->string('welcome_title')->nullable();
            }
            if (!Schema::hasColumn('tenants', 'welcome_desc')) {
                $table->text('welcome_desc')->nullable();
            }
            // Asumsi kolom logo_path & warna_primer sudah ada dari kapsul sebelumnya
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['subdomain', 'welcome_title', 'welcome_desc']);
        });
    }
};