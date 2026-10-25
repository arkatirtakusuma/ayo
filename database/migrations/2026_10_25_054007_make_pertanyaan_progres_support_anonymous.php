<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pertanyaan_progres', function (Blueprint $table) {
            $table->foreignId('id_user')->nullable()->change();
            $table->string('nama_penanya', 100)->nullable()->after('id_user');
            $table->string('no_hp_penanya', 20)->nullable()->after('nama_penanya');
        });
    }

    public function down(): void
    {
        Schema::table('pertanyaan_progres', function (Blueprint $table) {
            $table->dropColumn(['nama_penanya', 'no_hp_penanya']);
            $table->foreignId('id_user')->nullable(false)->change();
        });
    }
};