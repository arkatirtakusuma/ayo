<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BidangUrusan extends Model
{
    use BelongsToTenant;

    protected $table = 'bidang_urusan';

    protected $fillable = ['id_urusan', 'kode', 'nama', 'kode_singkat'];

    public function urusan(): BelongsTo
    {
        return $this->belongsTo(Urusan::class, 'id_urusan');
    }

    public function program(): HasMany
    {
        return $this->hasMany(Program::class, 'id_bidang_urusan');
    }
}