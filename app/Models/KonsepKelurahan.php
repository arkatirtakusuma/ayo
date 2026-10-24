<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KonsepKelurahan extends Model
{
    use BelongsToTenant;

    protected $table = 'konsep_kelurahan';

    protected $fillable = [
        'id_wilayah', 'tahun_siklus', 'tema_utama',
        'lokasi_prioritas_utama', 'status',
        'disepakati_lurah_pada', 'disepakati_forum_pada',
        'diverifikasi_bappeda_oleh', 'diverifikasi_bappeda_pada',
        'catatan_verifikasi',
    ];

    protected $casts = [
        'disepakati_lurah_pada' => 'datetime',
        'disepakati_forum_pada' => 'datetime',
        'diverifikasi_bappeda_pada' => 'datetime',
    ];

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'id_wilayah');
    }

    public function kampung(): HasMany
    {
        return $this->hasMany(KonsepKampung::class, 'id_konsep_kelurahan')
            ->orderBy('urutan');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_bappeda_oleh');
    }

    public function sudahDisepakati(): bool
    {
        return in_array($this->status, ['DISEPAKATI_FORUM', 'DIVERIFIKASI_BAPPEDA']);
    }
}