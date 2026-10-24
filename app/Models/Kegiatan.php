<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kegiatan extends Model
{
    use BelongsToTenant;

    protected $table = 'kegiatan';

    protected $fillable = ['id_program', 'kode', 'nama', 'kode_nasional'];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'id_program');
    }

    public function subKegiatan(): HasMany
    {
        return $this->hasMany(SubKegiatan::class, 'id_kegiatan');
    }
}