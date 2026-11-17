<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KonsepKampung extends Model
{
    use BelongsToTenant;

    protected $table = 'konsep_kampung';

    protected $fillable = [
        'tenant_id',
        'id_konsep_kelurahan',
        'id_wilayah_kampung', // <-- Tambahan
        'nama_kampung',
        'konsep_pembangunan',
        'lokasi_prioritas',
        'urutan',
        'ai_skor_kualitas',
        'ai_skor_keselarasan',
        'ai_catatan',
        'ai_dianalisis_pada',
    ];

    protected $casts = [
        'ai_dianalisis_pada' => 'datetime',
    ];

    public function konsepKelurahan(): BelongsTo
    {
        return $this->belongsTo(KonsepKelurahan::class, 'id_konsep_kelurahan');
    }

    public function wilayahKampung(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'id_wilayah_kampung');
    }
}