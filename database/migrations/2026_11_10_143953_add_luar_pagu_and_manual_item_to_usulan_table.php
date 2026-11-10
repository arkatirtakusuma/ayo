<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usulan', function (Blueprint $table) {
            $table->boolean('is_luar_pagu')->default(false)->after('status');
            $table->string('nama_item_manual')->nullable()->after('id_item_kamus');
        });
    }

    public function down(): void
    {
        Schema::table('usulan', function (Blueprint $table) {
            $table->dropColumn(['is_luar_pagu', 'nama_item_manual']);
        });
    }
};
