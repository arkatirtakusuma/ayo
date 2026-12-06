<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BpsDynamicMapping extends Model
{
    use BelongsToTenant;

    protected $table = 'bps_dynamic_mappings';

    protected $fillable = [
        'tenant_id', 'sektoral_dataset_id', 'nama_indikator',
        'var_id', 'domain_code', 'tahun_acuan', 'last_synced_at',
    ];

    protected $casts = [
        'last_synced_at' => 'datetime',
    ];

    public function dataset(): BelongsTo
    {
        return $this->belongsTo(SektoralDataset::class, 'sektoral_dataset_id');
    }
}