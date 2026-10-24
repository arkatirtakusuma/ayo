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

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}