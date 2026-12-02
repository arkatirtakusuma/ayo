<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class LaporanRingkasan extends Model
{
    use BelongsToTenant;

    protected $table = 'laporan_ringkasan';

    protected $fillable = [
        'tenant_id', 'tahun_siklus', 'jenis_laporan', 'versi', 'catatan_versi',
        'narasi_json', 'kpi_json', 'dibekukan_oleh',
    ];

    protected $casts = [
        'narasi_json' => 'array',
        'kpi_json' => 'array',
    ];

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'dibekukan_oleh');
    }
}