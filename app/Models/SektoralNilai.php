<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SektoralNilai extends Model
{
    protected $table = 'sektoral_nilai';

    protected $fillable = [
        'sektoral_dataset_id', 'tahun', 'nilai', 'nilai_teks', 'id_wilayah',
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