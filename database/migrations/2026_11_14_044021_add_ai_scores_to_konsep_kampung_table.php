<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('konsep_kampung', function (Blueprint $table) {
            $table->integer('ai_skor_kualitas')->nullable();
            $table->integer('ai_skor_keselarasan')->nullable();
            $table->text('ai_catatan')->nullable();
            $table->timestamp('ai_dianalisis_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('konsep_kampung', function (Blueprint $table) {
            $table->dropColumn(['ai_skor_kualitas', 'ai_skor_keselarasan', 'ai_catatan', 'ai_dianalisis_pada']);
        });
    }
};