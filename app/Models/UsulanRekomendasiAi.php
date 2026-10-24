<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsulanRekomendasiAi extends Model
{
    use BelongsToTenant;

    protected $table = 'usulan_rekomendasi_ai';

    protected $fillable = [
        'id_usulan', 'id_item_kamus', 'skor_kecocokan', 'urutan', 'dipilih',
    ];

    protected $casts = [
        'skor_kecocokan' => 'decimal:4',
        'dipilih' => 'boolean',
    ];

    public function usulan(): BelongsTo
    {
        return $this->belongsTo(Usulan::class, 'id_usulan');
    }

    public function itemKamus(): BelongsTo
    {
        return $this->belongsTo(ItemKamusUsulan::class, 'id_item_kamus');
    }
}