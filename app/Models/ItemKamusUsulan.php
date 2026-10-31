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
        'urutan_dalam_kategori', 'nama_item', 'definisi_operasional',
        'syarat_ketentuan', 'harga_satuan_teks', 'harga_satuan_min',
        'harga_satuan_max', 'satuan', 'id_item_induk',
        'status_perubahan', 'kode_nasional_lengkap',
        'perlu_mapping_nasional', 'aktif',
        'embedding_model', 'embedding_updated_at',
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

    public function induk(): BelongsTo
    {
        return $this->belongsTo(ItemKamusUsulan::class, 'id_item_induk');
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