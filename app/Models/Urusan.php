<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Urusan extends Model
{
    use BelongsToTenant;

    protected $table = 'urusan';

    protected $fillable = ['kode', 'nama'];

    public function bidangUrusan(): HasMany
    {
        return $this->hasMany(BidangUrusan::class, 'id_urusan');
    }
}