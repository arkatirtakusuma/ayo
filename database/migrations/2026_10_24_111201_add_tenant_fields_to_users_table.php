<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id')
                ->constrained('tenants')->cascadeOnDelete();
            $table->string('nik', 20)->nullable()->after('name');
            $table->string('no_hp', 20)->nullable()->after('email');
            $table->enum('verifikasi_identitas', ['NIK', 'OTP', 'BELUM'])
                ->default('BELUM');
            $table->enum('role', [
                'WARGA', 'OP_KELURAHAN', 'OP_KECAMATAN',
                'OP_SKPD', 'BAPPEDA', 'ADMIN',
            ])->default('WARGA');
            $table->foreignId('id_wilayah')->nullable()
                ->constrained('wilayah')->nullOnDelete();
            $table->foreignId('id_skpd')->nullable()
                ->constrained('skpd')->nullOnDelete();
            $table->boolean('aktif')->default(true);

            // Email dan password jadi nullable (warga bisa anonim)
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();

            $table->unique(['tenant_id', 'nik']);
            $table->index(['tenant_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['tenant_id']);
            $table->dropForeign(['id_wilayah']);
            $table->dropForeign(['id_skpd']);
            $table->dropUnique(['tenant_id', 'nik']);
            $table->dropIndex(['tenant_id', 'role']);

            $table->dropColumn([
                'tenant_id', 'nik', 'no_hp', 'verifikasi_identitas',
                'role', 'id_wilayah', 'id_skpd', 'aktif',
            ]);
        });
    }
};