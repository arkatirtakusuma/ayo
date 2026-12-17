<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SektoralDataset extends Model
{
    use BelongsToTenant;

    protected $table = 'sektoral_dataset';

    protected $fillable = [
        'tenant_id', 'satudata_dataset_id', 'sektoral_opd_id',
        'nama', 'id_api_satudata', 'bidang_urusan_nama', 'satuan',
        'definisi', 'konsep', 'interpretasi',
        'is_prioritas', 'diambil_pada',
        'sumber', 'sumber_keterangan_default',
        'embedding_model', 'embedding_updated_at',
    ];

    protected $casts = [
        'is_prioritas' => 'boolean',
        'diambil_pada' => 'datetime',
        'embedding_updated_at' => 'datetime',
    ];

    protected $hidden = ['embedding_vector'];

    public function opd(): BelongsTo
    {
        return $this->belongsTo(SektoralOpd::class, 'sektoral_opd_id');
    }

    public function nilais(): HasMany
    {
        return $this->hasMany(SektoralNilai::class, 'sektoral_dataset_id');
    }

    public function indikators(): HasMany
    {
        return $this->hasMany(SektoralIndikator::class, 'sektoral_dataset_id');
    }

    public function mappings(): HasMany
    {
        return $this->hasMany(SektoralKategoriMapping::class, 'sektoral_dataset_id');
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