<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KonfigurasiLog extends Model
{
    use BelongsToTenant;

    protected $table = 'konfigurasi_log';

    protected $fillable = [
        'id_konfigurasi', 'parameter', 'nilai_lama', 'nilai_baru',
        'alasan', 'mode_berlaku', 'aktor', 'waktu',
    ];

    protected $casts = [
        'waktu' => 'datetime',
    ];

    public function konfigurasi(): BelongsTo
    {
        return $this->belongsTo(KonfigurasiSiklus::class, 'id_konfigurasi');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aktor');
    }
}