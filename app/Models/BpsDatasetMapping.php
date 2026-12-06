<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BpsDatasetMapping extends Model
{
    use BelongsToTenant;

    protected $table = 'bps_dataset_mapping';

    protected $fillable = [
        'tenant_id', 'sektoral_dataset_id', 'domain_code',
        'subject_id', 'subject_name', 'table_id', 'table_title',
        'table_type', 'last_synced_at',
    ];

    protected $casts = [
        'last_synced_at' => 'datetime',
    ];

    public function dataset(): BelongsTo
    {
        return $this->belongsTo(SektoralDataset::class, 'sektoral_dataset_id');
    }
}