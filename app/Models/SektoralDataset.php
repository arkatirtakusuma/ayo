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
    ];

    protected $casts = [
        'is_prioritas' => 'boolean',
        'diambil_pada' => 'datetime',
    ];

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
}