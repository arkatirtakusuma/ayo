<?php

namespace App\Models;

use App\Enums\Kewenangan;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsulanKeputusanKewenangan extends Model
{
    use BelongsToTenant;

    protected $table = 'usulan_keputusan_kewenangan';

    protected $fillable = [
        'id_usulan', 'id_item_kamus', 'id_kriteria',
        'kewenangan', 'id_skpd_tujuan',
        'diputuskan_oleh', 'diputuskan_pada', 'catatan',
    ];

    protected $casts = [
        'kewenangan' => Kewenangan::class,
        'diputuskan_pada' => 'datetime',
    ];

    public function usulan(): BelongsTo
    {
        return $this->belongsTo(Usulan::class, 'id_usulan');
    }

    public function itemKamus(): BelongsTo
    {
        return $this->belongsTo(ItemKamusUsulan::class, 'id_item_kamus');
    }

    public function kriteria(): BelongsTo
    {
        return $this->belongsTo(ItemKriteriaKewenangan::class, 'id_kriteria');
    }

    public function skpdTujuan(): BelongsTo
    {
        return $this->belongsTo(Skpd::class, 'id_skpd_tujuan');
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }
}