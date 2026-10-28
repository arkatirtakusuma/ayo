<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class DummyItem extends Model
{
    use BelongsToTenant;

    protected $fillable = ['nama'];
}