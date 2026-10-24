<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Skpd extends Model
{
    use BelongsToTenant;

    protected $table = 'skpd';

    protected $fillable = ['kode', 'nama', 'singkatan', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];
}