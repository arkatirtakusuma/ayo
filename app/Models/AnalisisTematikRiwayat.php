<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalisisTematikRiwayat extends Model
{
    use BelongsToTenant;

    protected $table = 'analisis_tematik_riwayat';

    protected $fillable = [
        'tenant_id', 'id_user', 'judul_tema', 'hasil_json', 'anomali_json',
    ];

    protected $casts = [
        'hasil_json' => 'array',
        'anomali_json' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}