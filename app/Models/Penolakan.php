<?php

namespace App\Models;

use App\Enums\AlasanPenolakan;
use App\Enums\LevelPenolakan;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penolakan extends Model
{
    use BelongsToTenant;

    protected $table = 'penolakan';

    protected $fillable = [
        'id_usulan', 'level', 'alasan', 'catatan',
        'saran_tindakan', 'id_skpd_saran',
        'ditolak_oleh', 'ditolak_pada',
    ];

    protected $casts = [
        'level' => LevelPenolakan::class,
        'alasan' => AlasanPenolakan::class,
        'ditolak_pada' => 'datetime',
    ];

    public function usulan(): BelongsTo
    {
        return $this->belongsTo(Usulan::class, 'id_usulan');
    }

    public function skpdSaran(): BelongsTo
    {
        return $this->belongsTo(Skpd::class, 'id_skpd_saran');
    }

    public function penolak(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditolak_oleh');
    }
}