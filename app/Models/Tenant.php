<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    protected $fillable = [
        'kode_tenant',
        'nama_pemda',
        'domain',
        'logo_path',
        'warna_primer',
        'label_wilayah',
        'label_wilayah_induk',
        'versi_kepmendagri',
        'aktif',
    ];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    /**
     * Label wilayah tingkat kecamatan/kemantren/kapanewon sesuai Pemda.
     */
    public function labelWilayah(): string
    {
        return $this->label_wilayah ?: 'Kecamatan';
    }

    /**
     * Label wilayah induk (Kota/Kabupaten).
     */
    public function labelInduk(): string
    {
        return $this->label_wilayah_induk ?: 'Kota';
    }

    /**
     * Nama lengkap wilayah dengan label: "Kemantren Tegalrejo" atau "Kecamatan Jetis".
     */
    public function formatWilayah(?string $namaWilayah): string
    {
        return $namaWilayah
            ? "{$this->labelWilayah()} {$namaWilayah}"
            : $this->labelWilayah();
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}