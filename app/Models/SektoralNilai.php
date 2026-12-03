<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SektoralNilai extends Model
{
    protected $table = 'sektoral_nilai';

    protected $fillable = [
        'sektoral_dataset_id', 'tahun', 'nilai', 'nilai_teks', 'id_wilayah',
        'sumber_data', 'sumber_keterangan', 'di_override_at',
    ];

    protected $casts = [
        'nilai' => 'decimal:4',
        'tahun' => 'integer',
        'di_override_at' => 'datetime',
    ];

    /**
     * Scope: hanya tampilkan baris yang TIDAK sedang di-override manual.
     * Baris API yang di-override (di_override_at != null) disembunyikan.
     */
    public function scopeTampil($query)
    {
        return $query->whereNull('di_override_at');
    }

    public function dataset(): BelongsTo
    {
        return $this->belongsTo(SektoralDataset::class, 'sektoral_dataset_id');
    }

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'id_wilayah');
    }
}