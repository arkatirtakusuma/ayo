<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatStatus extends Model
{
    use BelongsToTenant;

    protected $table = 'riwayat_status';

    protected $fillable = [
        'id_usulan', 'status_lama', 'status_baru',
        'aktor', 'waktu', 'catatan',
    ];

    protected $casts = [
        'waktu' => 'datetime',
    ];

    public function usulan(): BelongsTo
    {
        return $this->belongsTo(Usulan::class, 'id_usulan');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aktor');
    }
}