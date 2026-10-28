<?php

namespace App\Models;

use App\Enums\JenisPermintaanKonsep;
use App\Enums\StatusPermintaanKonsep;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KonsepPermintaanPerbaikan extends Model
{
    use BelongsToTenant;

    protected $table = 'konsep_permintaan_perbaikan';

    protected $fillable = [
        'id_konsep_kelurahan', 'id_konsep_kampung',
        'jenis', 'asal_permintaan', 'alasan', 'saran',
        'diminta_oleh', 'diminta_pada',
        'status',
        'ditanggapi_oleh', 'ditanggapi_pada', 'catatan_kelurahan', 'selesai_pada',
        'diverifikasi_oleh', 'diverifikasi_pada', 'catatan_verifikasi',
        'is_darurat',
    ];

    protected $casts = [
        'jenis' => JenisPermintaanKonsep::class,
        'status' => StatusPermintaanKonsep::class,
        'diminta_pada' => 'datetime',
        'ditanggapi_pada' => 'datetime',
        'selesai_pada' => 'datetime',
        'diverifikasi_pada' => 'datetime',
        'is_darurat' => 'boolean',
    ];

    public function konsepKelurahan(): BelongsTo
    {
        return $this->belongsTo(KonsepKelurahan::class, 'id_konsep_kelurahan');
    }

    public function konsepKampung(): BelongsTo
    {
        return $this->belongsTo(KonsepKampung::class, 'id_konsep_kampung');
    }

    public function peminta(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diminta_oleh');
    }

    public function penanggap(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditanggapi_oleh');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }
}