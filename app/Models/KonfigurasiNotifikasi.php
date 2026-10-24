<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KonfigurasiNotifikasi extends Model
{
    use BelongsToTenant;

    protected $table = 'konfigurasi_notifikasi';

    protected $fillable = [
        'id_konfigurasi', 'notif_h_minus', 'eskalasi_h_plus',
        'interval_tanya_progres', 'kanal', 'penerima_eskalasi',
    ];

    public function konfigurasi(): BelongsTo
    {
        return $this->belongsTo(KonfigurasiSiklus::class, 'id_konfigurasi');
    }
}