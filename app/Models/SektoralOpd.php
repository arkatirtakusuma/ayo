<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SektoralOpd extends Model
{
    use BelongsToTenant;

    protected $table = 'sektoral_opd';

    protected $fillable = [
        'tenant_id', 'satudata_opd_id', 'nama', 'id_api_satudata', 'is_prioritas', 'diambil_pada',
    ];

    protected $casts = [
        'is_prioritas' => 'boolean',
        'diambil_pada' => 'datetime',
    ];

    public function datasets(): HasMany
    {
        return $this->hasMany(SektoralDataset::class, 'sektoral_opd_id');
    }
}