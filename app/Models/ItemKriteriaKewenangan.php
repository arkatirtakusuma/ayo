<?php

namespace App\Models;

use App\Enums\Kewenangan;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemKriteriaKewenangan extends Model
{
    use BelongsToTenant;

    protected $table = 'item_kriteria_kewenangan';

    protected $fillable = [
        'id_item', 'prioritas', 'nama_kriteria', 'tipe_evaluasi',
        'sumber_data', 'konfigurasi_evaluasi', 'kewenangan_hasil',
        'id_skpd_pelaksana', 'is_default', 'catatan', 'aktif',
    ];

    protected $casts = [
        'kewenangan_hasil' => Kewenangan::class,
        'konfigurasi_evaluasi' => 'array',
        'is_default' => 'boolean',
        'aktif' => 'boolean',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemKamusUsulan::class, 'id_item');
    }

    public function skpdPelaksana(): BelongsTo
    {
        return $this->belongsTo(Skpd::class, 'id_skpd_pelaksana');
    }
}