<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usulan', function (Blueprint $table) {
            $table->boolean('is_pokir')->default(false)->after('sumber_usulan');
            $table->foreignId('id_dpr')->nullable()->after('is_pokir')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('usulan', function (Blueprint $table) {
            $table->dropForeign(['id_dpr']);
            $table->dropColumn(['is_pokir', 'id_dpr']);
        });
    }
};