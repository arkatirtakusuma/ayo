<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SektoralIndikator extends Model
{
    protected $table = 'sektoral_indikator';

    protected $fillable = [
        'sektoral_dataset_id', 'nama', 'id_wilayah', 'tahun',
        'nilai', 'nilai_teks',
    ];

    protected $casts = [
        'nilai' => 'decimal:4',
        'tahun' => 'integer',
    ];

    public function dataset(): BelongsTo
    {
        return $this->belongsTo(SektoralDataset::class, 'sektoral_dataset_id');
    }

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'id_wilayah');
    }
}