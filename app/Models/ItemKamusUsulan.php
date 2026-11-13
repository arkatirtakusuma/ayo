<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItemKamusUsulan extends Model
{
    use BelongsToTenant;

    protected $table = 'item_kamus_usulan';

    protected $fillable = [
        'tahun_kamus', 'id_kategori_item', 'kode',
        'urutan_dalam_kategori', 'nama_item', 'keywords', 'definisi_operasional',
        'syarat_ketentuan', 'harga_satuan_teks', 'harga_satuan_min',
        'harga_satuan_max', 'satuan', 'id_item_induk',
        'status_perubahan', 'kode_nasional_lengkap',
        'perlu_mapping_nasional', 'aktif',
        'embedding_model', 'embedding_updated_at',
        'kode_konsep', 'auto_diff_warning',
    ];

    protected $casts = [
        'harga_satuan_min' => 'decimal:2',
        'harga_satuan_max' => 'decimal:2',
        'kode_nasional_lengkap' => 'boolean',
        'perlu_mapping_nasional' => 'boolean',
        'aktif' => 'boolean',
        'embedding_updated_at' => 'datetime',
    ];

    // Sembunyikan embedding dari JSON default (bisa besar)
    protected $hidden = ['embedding_vector'];

    /**
     * Generate kode_konsep unik untuk tenant ini berdasarkan nama item.
     * Contoh: "Drainase Tertutup" → "DRAINASE_TERTUTUP"
     */
    public function generateKodeKonsep(): string
    {
        $base = strtoupper(\Illuminate\Support\Str::slug($this->nama_item, '_'));

        if ($base === '') {
            $base = 'ITEM';
        }

        // Tidak ada truncation — kolom kode_konsep bertipe TEXT (unlimited).
        // Nama item sepanjang apapun akan tersimpan utuh.

        $kode = $base;
        $counter = 1;

        while (static::withoutGlobalScopes()
            ->where('tenant_id', $this->tenant_id)
            ->where('kode_konsep', $kode)
            ->where('id', '!=', $this->id)
            ->exists()
        ) {
            $kode = $base . '_' . (++$counter);
        }

        return $kode;
    }

    /**
     * Semua versi item ini di tahun lain (timeline view).
     */
    public function versiSemua()
    {
        if (! $this->kode_konsep) {
            return collect([$this]);
        }

        return static::withoutGlobalScope()
            ->where('tenant_id', $this->tenant_id)
            ->where('kode_konsep', $this->kode_konsep)
            ->orderBy('tahun_kamus')
            ->get();
    }

    /**
 * Versi tahun sebelumnya berdasarkan id_item_induk.
    */
    public function induk()
    {
        return $this->belongsTo(static::class, 'id_item_induk');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriItem::class, 'id_kategori_item');
    }

    public function kriteria(): HasMany
    {
        return $this->hasMany(ItemKriteriaKewenangan::class, 'id_item')
            ->orderBy('prioritas');
    }

    public function regulasi(): HasMany
    {
        return $this->hasMany(KamusRegulasi::class, 'id_item');
    }

    public function usulan(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Usulan::class, 'id_item_kamus');
    }

    /**
     * Helper: ambil embedding sebagai array float.
     * Kolom vector di PostgreSQL dikembalikan sebagai string "[0.1,0.2,...]".
     */
    public function getEmbeddingArray(): ?array
    {
        $raw = $this->getRawOriginal('embedding_vector');
        if (! $raw) {
            return null;
        }
        return array_map('floatval', explode(',', trim($raw, '[]')));
    }
}