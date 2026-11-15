<?php

namespace App\Models;

use App\Enums\LokasiSumber;
use App\Enums\StatusKeselarasanTema;
use App\Enums\StatusUsulan;
use App\Enums\SumberUsulan;
use App\Enums\VerifikasiStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Usulan extends Model
{
    use BelongsToTenant;

    protected $table = 'usulan';

    protected $fillable = [
        'kode_ayo', 'tahun_siklus',
        'id_warga', 'id_wilayah', 'sumber_usulan',
        'id_item_kamus', 'id_kategori_item',
        'permasalahan', 'manfaat', 'uraian_kelompok_sasaran',
        'sasaran_miskin', 'sasaran_difabel', 'sasaran_anak',
        'sasaran_perempuan', 'sasaran_lansia',
        'contact_person', 'contact_hp',
        'volume_teks', 'volume_nilai', 'volume_satuan',
        'estimasi_harga_warga',
        'pembiayaan_kelurahan', 'pembiayaan_pd', 'pembiayaan_lain',
        'nama_pd_unit', 'formula_biaya_asli',
        'id_konsep_kelurahan', 'id_konsep_kampung',
        'status_keselarasan_tema', 'alasan_keselarasan', 'perlu_review_konsep',
        'status', 'sla_deadline', 'id_konfigurasi_siklus',
        'mode_tunda', 'id_usulan_induk', 'perlu_prioritas',
        'lokasi_dalam_wilayah',
        'lokasi_pekerjaan_teks',
        'lokasi_pekerjaan_sumber',
        'lokasi_pekerjaan_diverifikasi_oleh',
        'lokasi_pekerjaan_diverifikasi_pada',
        'verifikasi_status', 'kode_unik_warga',
        'nama_item_snapshot',
        'harga_satuan_min_snapshot',
        'harga_satuan_max_snapshot',
        'satuan_snapshot',
        'kode_item_snapshot',
        'embedding_vector',
        'embedding_model',
        'embedding_updated_at',
        'ai_sasaran_id',
        'ai_skor_sasaran',
        'ai_dianalisis_pada',
        'nama_item_manual',
        'is_luar_pagu',
    ];

    protected $casts = [
        'sumber_usulan' => SumberUsulan::class,
        'status' => StatusUsulan::class,
        'status_keselarasan_tema' => StatusKeselarasanTema::class,
        'lokasi_sumber' => LokasiSumber::class,
        'verifikasi_status' => VerifikasiStatus::class,
        'sasaran_miskin' => 'boolean',
        'sasaran_difabel' => 'boolean',
        'sasaran_anak' => 'boolean',
        'sasaran_perempuan' => 'boolean',
        'sasaran_lansia' => 'boolean',
        'perlu_review_konsep' => 'boolean',
        'mode_tunda' => 'boolean',
        'perlu_prioritas' => 'boolean',
        'lokasi_dalam_wilayah' => 'boolean',
        'sla_deadline' => 'datetime',
        'lokasi_diambil_pada' => 'datetime',
        'volume_nilai' => 'decimal:3',
        'pembiayaan_kelurahan' => 'decimal:2',
        'pembiayaan_pd' => 'decimal:2',
        'pembiayaan_lain' => 'decimal:2',
        'lokasi_akurasi_meter' => 'decimal:2',
        'lokasi_pekerjaan_sumber' => LokasiSumber::class,
        'lokasi_pekerjaan_diverifikasi_pada' => 'datetime',
        'harga_satuan_min_snapshot' => 'decimal:2',
        'harga_satuan_max_snapshot' => 'decimal:2',
        'is_luar_pagu' => 'boolean',
    ];

    // ================================================================
    // RELASI
    // ================================================================

    public function warga(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_warga');
    }

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'id_wilayah');
    }

    public function itemKamus(): BelongsTo
    {
        return $this->belongsTo(ItemKamusUsulan::class, 'id_item_kamus');
    }

    public function kategoriItem(): BelongsTo
    {
        return $this->belongsTo(KategoriItem::class, 'id_kategori_item');
    }

    public function konsepKelurahan(): BelongsTo
    {
        return $this->belongsTo(KonsepKelurahan::class, 'id_konsep_kelurahan');
    }

    public function konsepKampung(): BelongsTo
    {
        return $this->belongsTo(KonsepKampung::class, 'id_konsep_kampung');
    }

    public function konfigurasiSiklus(): BelongsTo
    {
        return $this->belongsTo(KonfigurasiSiklus::class, 'id_konfigurasi_siklus');
    }

    public function usulanInduk(): BelongsTo
    {
        return $this->belongsTo(Usulan::class, 'id_usulan_induk');
    }

    public function rekomendasiAi(): HasMany
    {
        return $this->hasMany(UsulanRekomendasiAi::class, 'id_usulan')
            ->orderBy('urutan');
    }

    public function keputusanKewenangan(): HasMany
    {
        return $this->hasMany(UsulanKeputusanKewenangan::class, 'id_usulan');
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class, 'id_usulan')
            ->orderByDesc('waktu');
    }

    public function penerusanSkpd(): HasMany
    {
        return $this->hasMany(PenerusanSkpd::class, 'id_usulan')
            ->orderBy('urutan');
    }

    public function verifikasiBappeda(): HasMany
    {
        return $this->hasMany(VerifikasiBappeda::class, 'id_usulan');
    }

    public function penolakan(): HasMany
    {
        return $this->hasMany(Penolakan::class, 'id_usulan');
    }

    public function rekapKota(): HasOne
    {
        return $this->hasOne(RekapKota::class, 'id_usulan');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'id_usulan');
    }

    public function pertanyaanProgres(): HasMany
    {
        return $this->hasMany(PertanyaanProgres::class, 'id_usulan')
            ->orderByDesc('diajukan_pada');
    }

    public function verifikatorLokasi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lokasi_pekerjaan_diverifikasi_oleh');
    }

    public function terkaitSebagaiA(): HasMany
    {
        return $this->hasMany(UsulanTerkait::class, 'id_usulan_a');
    }

    public function terkaitSebagaiB(): HasMany
    {
        return $this->hasMany(UsulanTerkait::class, 'id_usulan_b');
    }

    // ================================================================
    // HELPER: PENERUSAN / STATUS
    // ================================================================

    public function penerusanAktif(): ?PenerusanSkpd
    {
        return $this->penerusanSkpd()
            ->whereIn('status_tanggapan', ['MENUNGGU', 'LEWAT_SLA'])
            ->orderByDesc('urutan')
            ->first();
    }

    /**
     * Ambil koordinat geotag sebagai [lat, lng].
     * Kolom geography dikembalikan PostgreSQL sebagai WKT/hex, perlu ST_X/ST_Y.
     */
    public function getKoordinat(): ?array
    {
        $raw = $this->getRawOriginal('lokasi_usulan');
        if (! $raw) {
            return null;
        }

        $row = \DB::selectOne(
            'SELECT ST_Y(lokasi_usulan::geometry) AS lat, ST_X(lokasi_usulan::geometry) AS lng
             FROM usulan WHERE id = ?',
            [$this->id]
        );

        return $row && $row->lat !== null
            ? ['lat' => (float) $row->lat, 'lng' => (float) $row->lng]
            : null;
    }

    // ================================================================
    // SNAPSHOT KAMUS (v17.0)
    // ----------------------------------------------------------------
    // Usulan menyimpan snapshot data kamus saat usulan dibuat, supaya
    // perubahan kamus di masa depan TIDAK mengubah tampilan usulan lama.
    // Backfill sudah dijalankan; untuk data baru, applySnapshotFromKamus()
    // wajib dipanggil setelah id_item_kamus di-set.
    // ================================================================

    /**
     * Apakah usulan ini sudah punya snapshot?
     * Data lama yang belum di-backfill → false.
     */
    public function hasSnapshot(): bool
    {
        return $this->nama_item_snapshot !== null
            && $this->nama_item_snapshot !== '';
    }

    /**
     * Salin field material dari ItemKamusUsulan ke kolom snapshot di usulan ini.
     * Dipanggil saat:
     *   - Warga submit usulan (setelah id_item_kamus di-set)
     *   - Operator Kelurahan mengganti item kamus usulan
     *
     * @param  bool  $save  Apakah langsung ->save(). Set false kalau caller
     *                      mau mengontrol kapan save terjadi.
     */
    public function applySnapshotFromKamus(?ItemKamusUsulan $item, bool $save = true): void
    {
        if (! $item) {
            return;
        }

        $this->forceFill([
            'nama_item_snapshot'        => $item->nama_item,
            'harga_satuan_min_snapshot' => $item->harga_satuan_min,
            'harga_satuan_max_snapshot' => $item->harga_satuan_max,
            'satuan_snapshot'           => $item->satuan,
            'kode_item_snapshot'        => $item->kode,
        ]);

        if ($save) {
            $this->save();
        }
    }

    /**
     * Nama item untuk tampilan.
     * Prioritas: snapshot → relasi → fallback.
     */
    public function namaItemTampil(): string
    {
        return $this->nama_item_snapshot
            ?? $this->itemKamus?->nama_item
            ?? '—';
    }

    /**
     * Harga minimum untuk tampilan.
     */
    public function hargaMinTampil(): ?float
    {
        $val = $this->harga_satuan_min_snapshot ?? $this->itemKamus?->harga_satuan_min;
        return $val !== null ? (float) $val : null;
    }

    /**
     * Harga maksimum untuk tampilan.
     */
    public function hargaMaxTampil(): ?float
    {
        $val = $this->harga_satuan_max_snapshot ?? $this->itemKamus?->harga_satuan_max;
        return $val !== null ? (float) $val : null;
    }

    /**
     * Satuan untuk tampilan.
     */
    public function satuanTampil(): string
    {
        return $this->satuan_snapshot
            ?? $this->itemKamus?->satuan
            ?? '—';
    }

    /**
     * Kode item (mis. 01.02) untuk tampilan.
     */
    public function kodeItemTampil(): string
    {
        return $this->kode_item_snapshot
            ?? $this->itemKamus?->kode
            ?? '—';
    }

    /**
     * Ringkasan harga + satuan untuk PDF / list.
     * Contoh: "Rp 500.000 – Rp 750.000 / meter"
     */
    public function hargaSatuanTampil(bool $formatRupiah = true): string
    {
        $min = $this->hargaMinTampil();
        $max = $this->hargaMaxTampil();
        $satuan = $this->satuanTampil();

        if ($min === null && $max === null) {
            return '—';
        }

        $fmt = fn ($v) => $formatRupiah
            ? 'Rp ' . number_format($v, 0, ',', '.')
            : number_format($v, 0, ',', '.');

        if ($min !== null && $max !== null && $min != $max) {
            return $fmt($min) . ' – ' . $fmt($max) . ($satuan !== '—' ? ' / ' . $satuan : '');
        }

        return $fmt($min ?? $max) . ($satuan !== '—' ? ' / ' . $satuan : '');
    }

    // ================================================================
    // ACCESSOR LEGACY
    // ================================================================

    public function getKodeUnikWargaTampilAttribute(): ?string
    {
        return $this->kode_unik_warga;
    }

    // Tambahkan relasi ini di bagian bawah class
    public function aiMisi()
    {
        return $this->belongsTo(\App\Models\VisiMisi::class, 'ai_sasaran_id');
    }
}