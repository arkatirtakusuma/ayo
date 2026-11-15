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
        'nama_kampung',
        'konsep_pembangunan',
        'lokasi_prioritas',
        'urutan',
        'ai_skor_kualitas',       // <-- Tambahan
        'ai_skor_keselarasan',    // <-- Tambahan
        'ai_catatan',             // <-- Tambahan
        'ai_dianalisis_pada',     // <-- Tambahan
    ];

    protected $casts = [
        'ai_dianalisis_pada' => 'datetime',
    ];

    public function konsepKelurahan(): BelongsTo
    {
        return $this->belongsTo(KonsepKelurahan::class, 'id_konsep_kelurahan');
    }
}