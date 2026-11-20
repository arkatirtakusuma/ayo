<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaguKelurahan extends Model
{
    protected $table = 'pagu_kelurahan';

    protected $fillable = [
        'tenant_id',
        'tahun_siklus',
        'id_wilayah',
        'nominal',
    ];

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'id_wilayah');
    }
}