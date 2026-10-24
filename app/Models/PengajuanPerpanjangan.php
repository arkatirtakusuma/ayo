<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajuanPerpanjangan extends Model
{
    use BelongsToTenant;

    protected $table = 'pengajuan_perpanjangan';

    protected $fillable = [
        'id_penerusan', 'alasan',
        'diajukan_oleh', 'diajukan_pada',
        'disetujui', 'disetujui_oleh', 'disetujui_pada',
        'catatan_bappeda',
    ];

    protected $casts = [
        'diajukan_pada' => 'datetime',
        'disetujui_pada' => 'datetime',
        'disetujui' => 'boolean',
    ];

    public function penerusan(): BelongsTo
    {
        return $this->belongsTo(PenerusanSkpd::class, 'id_penerusan');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }
}