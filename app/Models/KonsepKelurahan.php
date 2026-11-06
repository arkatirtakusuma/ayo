<?php

namespace App\Models;

use App\Enums\StatusKonsep;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KonsepKelurahan extends Model
{
    use BelongsToTenant;

    protected $table = 'konsep_kelurahan';

    protected $fillable = [
        'id_wilayah',
        'tahun_siklus',
        'tema_utama',
        'lokasi_prioritas_utama',
        'status',
        'disepakati_lurah_pada',
        'disepakati_forum_pada',
        'diverifikasi_kecamatan_oleh',
        'diverifikasi_kecamatan_pada',
        'catatan_verifikasi_kecamatan',
        'diverifikasi_bappeda_oleh',
        'diverifikasi_bappeda_pada',
        'catatan_verifikasi',
        'embedding_vector',
    ];

    protected $casts = [
        'status' => StatusKonsep::class,
        'disepakati_lurah_pada' => 'datetime',
        'disepakati_forum_pada' => 'datetime',
        'diverifikasi_kecamatan_pada' => 'datetime',
        'diverifikasi_bappeda_pada' => 'datetime',
    ];

    // ============================================================
    // RELASI
    // ============================================================

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'id_wilayah');
    }

    public function kampung(): HasMany
    {
        return $this->hasMany(KonsepKampung::class, 'id_konsep_kelurahan')
            ->orderBy('urutan');
    }

    public function permintaanPerbaikan(): HasMany
    {
        return $this->hasMany(KonsepPermintaanPerbaikan::class, 'id_konsep_kelurahan')
            ->orderByDesc('diminta_pada');
    }

    public function verifikatorKecamatan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_kecamatan_oleh');
    }

    public function verifikatorBappeda(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_bappeda_oleh');
    }

    public function evaluasiRelevansi()
    {
        return $this->hasMany(EvaluasiRelevansi::class, 'id_konsep_kelurahan');
    }

    // ============================================================
    // HELPER
    // ============================================================

    public function sudahDisepakati(): bool
    {
        return in_array($this->status, [
            StatusKonsep::DISEPAKATI_FORUM,
            StatusKonsep::DIVERIFIKASI_KECAMATAN,
            StatusKonsep::DIVERIFIKASI_BAPPEDA,
        ], true);
    }

    public function sudahDiverifikasiKecamatan(): bool
    {
        return in_array($this->status, [
            StatusKonsep::DIVERIFIKASI_KECAMATAN,
            StatusKonsep::DIVERIFIKASI_BAPPEDA,
        ], true);
    }

    public function sudahFinal(): bool
    {
        return $this->status === StatusKonsep::DIVERIFIKASI_BAPPEDA;
    }
}