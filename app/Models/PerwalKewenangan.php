<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class PerwalKewenangan extends Model
{
    use BelongsToTenant;

    protected $table = 'perwal_kewenangan';

    protected $fillable = [
        'jenis', 'nomor', 'tahun', 'tentang', 'versi',
        'berlaku_mulai', 'berlaku_akhir', 'file_path', 'aktif',
    ];

    protected $casts = [
        'berlaku_mulai' => 'date',
        'berlaku_akhir' => 'date',
        'aktif' => 'boolean',
    ];
}