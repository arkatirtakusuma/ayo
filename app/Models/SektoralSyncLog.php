<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class SektoralSyncLog extends Model
{
    use BelongsToTenant;

    protected $table = 'sektoral_sync_log';

    public $timestamps = false;

    protected $fillable = [
        'tenant_id', 'satudata_opd_id', 'satudata_dataset_id',
        'action', 'status', 'pesan', 'durasi_ms',
        'created_at', 'selesai_pada',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'selesai_pada' => 'datetime',
        'durasi_ms' => 'integer',
    ];
}