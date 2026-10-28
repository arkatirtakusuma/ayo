<?php

namespace App\Models;

use App\Enums\EntitasAudit;
use App\Enums\JenisAksi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * AuditLog TIDAK memakai BelongsToTenant karena:
 * - tenant_id nullable (untuk aksi sistem sebelum tenant ter-bind)
 * - audit harus tetap tercatat meski tenant sudah dihapus
 */
class AuditLog extends Model
{
    protected $table = 'audit_log';

    protected $fillable = [
        'tenant_id', 'aktor', 'aksi', 'entitas', 'id_entitas',
        'data_lama', 'data_baru', 'ip_address', 'user_agent', 'waktu',
        'catatan',
    ];

    protected $casts = [
        'aksi' => JenisAksi::class,
        'entitas' => EntitasAudit::class,
        'data_lama' => 'array',
        'data_baru' => 'array',
        'waktu' => 'datetime',
    ];

    public function aktor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aktor');
    }
}