<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wilayah extends Model
{
    use BelongsToTenant;

    protected $table = 'wilayah';

    protected $fillable = ['kode', 'nama', 'level', 'id_induk', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    public function induk(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'id_induk');
    }

    public function anak(): HasMany
    {
        return $this->hasMany(Wilayah::class, 'id_induk');
    }
}