<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('label_kelurahan', 50)
                ->default('Kelurahan')
                ->after('label_wilayah');
            $table->string('label_kampung', 50)
                ->default('Kampung')
                ->after('label_kelurahan');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['label_kelurahan', 'label_kampung']);
        });
    }
};