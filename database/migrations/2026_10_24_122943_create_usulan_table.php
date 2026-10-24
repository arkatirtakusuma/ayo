<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usulan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('kode_ayo', 60)->unique();
            $table->integer('tahun_siklus');

            // Relasi identitas
            $table->foreignId('id_warga')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->foreignId('id_wilayah')->nullable()
                ->constrained('wilayah')->nullOnDelete();
            $table->string('sumber_usulan', 30)->default('KELURAHAN');

            // Referensi kamus (nullable — bisa perlu pencocokan manual)
            $table->foreignId('id_item_kamus')->nullable()
                ->constrained('item_kamus_usulan')->nullOnDelete();
            $table->foreignId('id_kategori_item')->nullable()
                ->constrained('kategori_item')->nullOnDelete();

            // Konten
            $table->text('permasalahan');
            $table->text('manfaat')->nullable();
            $table->text('uraian_kelompok_sasaran')->nullable();

            // 5 boolean sasaran
            $table->boolean('sasaran_miskin')->default(false);
            $table->boolean('sasaran_difabel')->default(false);
            $table->boolean('sasaran_anak')->default(false);
            $table->boolean('sasaran_perempuan')->default(false);
            $table->boolean('sasaran_lansia')->default(false);

            // Lokasi & kontak
            $table->text('lokasi_teks')->nullable();
            $table->string('contact_person', 100)->nullable();
            $table->string('contact_hp', 20)->nullable();

            // Volume
            $table->text('volume_teks')->nullable();
            $table->decimal('volume_nilai', 15, 3)->nullable();
            $table->string('volume_satuan', 50)->nullable();

            // Pembiayaan (3 sumber)
            $table->decimal('pembiayaan_kelurahan', 15, 2)->default(0);
            $table->decimal('pembiayaan_pd', 15, 2)->default(0);
            $table->decimal('pembiayaan_lain', 15, 2)->default(0);
            $table->string('nama_pd_unit', 150)->nullable();
            $table->text('formula_biaya_asli')->nullable();

            // Konsep (Form 1)
            $table->foreignId('id_konsep_kelurahan')->nullable()
                ->constrained('konsep_kelurahan')->nullOnDelete();
            $table->foreignId('id_konsep_kampung')->nullable()
                ->constrained('konsep_kampung')->nullOnDelete();
            $table->string('status_keselarasan_tema', 30)->default('BELUM_DINILAI');
            $table->text('alasan_keselarasan')->nullable();
            $table->boolean('perlu_review_konsep')->default(false);

            // Status & alur
            $table->string('status', 50)->default('USULAN_BARU');
            $table->timestamp('sla_deadline')->nullable();
            $table->foreignId('id_konfigurasi_siklus')->nullable()
                ->constrained('konfigurasi_siklus')->nullOnDelete();
            $table->boolean('mode_tunda')->default(false);
            $table->foreignId('id_usulan_induk')->nullable()
                ->constrained('usulan')->nullOnDelete();
            $table->boolean('perlu_prioritas')->default(false);

            // Geotag attributes (diisi via raw SQL setelah create)
            $table->decimal('lokasi_akurasi_meter', 8, 2)->nullable();
            $table->string('lokasi_sumber', 30)->default('TIDAK_TERSEDIA');
            $table->boolean('lokasi_dalam_wilayah')->nullable();
            $table->timestamp('lokasi_diambil_pada')->nullable();

            // Verifikasi identitas
            $table->string('verifikasi_status', 30)->default('BELUM_TERVERIFIKASI');
            $table->string('kode_unik_warga', 20)->nullable();

            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'tahun_siklus']);
            $table->index(['tenant_id', 'id_wilayah']);
        });

        // Kolom geotag PostGIS — raw SQL karena bukan tipe standar
        DB::statement('ALTER TABLE usulan ADD COLUMN lokasi_usulan geography(POINT, 4326) NULL');
        DB::statement('CREATE INDEX usulan_lokasi_gist ON usulan USING GIST (lokasi_usulan)');

        // Guardrail: hanya satu konfigurasi AKTIF per tenant (opsional, komentar jika belum perlu)
        // DB::statement("CREATE UNIQUE INDEX konfigurasi_aktif_unique ON konfigurasi_siklus (tenant_id) WHERE status = 'AKTIF'");
    }

    public function down(): void
    {
        Schema::dropIfExists('usulan');
    }
};