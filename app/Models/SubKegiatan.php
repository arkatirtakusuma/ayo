<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubKegiatan extends Model
{
    use BelongsToTenant;

    protected $table = 'sub_kegiatan';

    protected $fillable = ['id_kegiatan', 'kode', 'nama', 'kode_nasional'];

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(Kegiatan::class, 'id_kegiatan');
    }
}