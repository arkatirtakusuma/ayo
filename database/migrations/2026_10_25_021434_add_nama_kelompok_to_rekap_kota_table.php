<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rekap_kota', function (Blueprint $table) {
            $table->string('nama_kelompok', 200)
                ->nullable()
                ->after('dikelompokkan_dengan');

            $table->boolean('adalah_leader_kelompok')
                ->default(false)
                ->after('nama_kelompok');
        });
    }

    public function down(): void
    {
        Schema::table('rekap_kota', function (Blueprint $table) {
            $table->dropColumn(['nama_kelompok', 'adalah_leader_kelompok']);
        });
    }
};