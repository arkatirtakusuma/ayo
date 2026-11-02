<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KamusTahunLog extends Model
{
    use BelongsToTenant;

    protected $table = 'kamus_tahun_log';
    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'kamus_tahun_id',
        'tahun_kamus',
        'action',
        'from_status',
        'to_status',
        'alasan',
        'acted_by',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function kamusTahun(): BelongsTo
    {
        return $this->belongsTo(KamusTahun::class, 'kamus_tahun_id');
    }

    public function aktor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acted_by');
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'BUKA'         => 'Dibuka',
            'TUTUP'        => 'Ditutup',
            'REVERT_DRAFT' => 'Dikembalikan ke Draft',
            default        => $this->action,
        };
    }

    public function actionColor(): string
    {
        return match ($this->action) {
            'BUKA'         => 'emerald',
            'TUTUP'        => 'amber',
            'REVERT_DRAFT' => 'blue',
            default        => 'slate',
        };
    }
}