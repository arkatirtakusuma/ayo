<?php

namespace App\Models;

use App\Enums\KanalNotifikasi;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    use BelongsToTenant;

    protected $table = 'notifikasi';

    protected $fillable = [
        'id_user', 'id_usulan', 'jenis', 'pesan', 'url',
        'kanal', 'terkirim_pada', 'dibaca_pada', 'archived_at',
    ];

    protected $casts = [
        'kanal' => KanalNotifikasi::class,
        'terkirim_pada' => 'datetime',
        'dibaca_pada' => 'datetime',
        'archived_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function usulan(): BelongsTo
    {
        return $this->belongsTo(Usulan::class, 'id_usulan');
    }

    public function sudahDibaca(): bool
    {
        return $this->dibaca_pada !== null;
    }

    public function sudahDiarsip(): bool
    {
        return $this->archived_at !== null;
    }
}