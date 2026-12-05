<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sektoral_dataset', function (Blueprint $table) {
            $table->text('konsep')->nullable()->after('definisi');
            $table->text('interpretasi')->nullable()->after('konsep');
        });
    }

    public function down(): void
    {
        Schema::table('sektoral_dataset', function (Blueprint $table) {
            $table->dropColumn(['konsep', 'interpretasi']);
        });
    }
};