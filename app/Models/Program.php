<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends Model
{
    use BelongsToTenant;

    protected $table = 'program';

    protected $fillable = ['id_bidang_urusan', 'kode', 'nama', 'kode_nasional'];

    public function bidangUrusan(): BelongsTo
    {
        return $this->belongsTo(BidangUrusan::class, 'id_bidang_urusan');
    }

    public function kegiatan(): HasMany
    {
        return $this->hasMany(Kegiatan::class, 'id_program');
    }
}