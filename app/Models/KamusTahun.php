<?php

namespace App\Models;

use App\Enums\StatusKamusTahun;
use App\Models\Concerns\BelongsToTenant;   // ← DIPERBAIKI
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KamusTahun extends Model
{
    use BelongsToTenant;   // ← hapus HasFactory (tidak dipakai)

    protected $table = 'kamus_tahun';

    protected $fillable = [
        'tenant_id',
        'tahun_kamus',
        'status',
        'dibuka_oleh',
        'dibuka_pada',
        'ditutup_oleh',
        'ditutup_pada',
    ];

    protected function casts(): array
    {
        return [
            'tahun_kamus'  => 'integer',
            'status'       => StatusKamusTahun::class,
            'dibuka_pada'  => 'datetime',
            'ditutup_pada' => 'datetime',
        ];
    }

    public function dibukaOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuka_oleh');
    }

    public function ditutupOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditutup_oleh');
    }

    // ============ Helpers ============

    public function isDraft(): bool  { return $this->status === StatusKamusTahun::DRAFT; }
    public function isOpen(): bool   { return $this->status === StatusKamusTahun::OPEN; }
    public function isClosed(): bool { return $this->status === StatusKamusTahun::CLOSED; }

    /**
     * Apakah kamus tahun X sudah dibuka (OPEN) untuk tenant aktif?
     * Dipakai sebagai gate warga sebelum bisa submit usulan.
     */
    public static function terbukaUntuk(int $tahun): bool
    {
        return static::where('tahun_kamus', $tahun)
            ->where('status', StatusKamusTahun::OPEN->value)
            ->exists();
    }

    /**
     * Ambil atau buat entri KamusTahun untuk tahun tertentu.
     * Default status DRAFT.
     */
    public static function untukTahun(int $tahun): self
    {
        return static::firstOrCreate(
            ['tahun_kamus' => $tahun],
            ['status' => StatusKamusTahun::DRAFT->value],
        );
    }
}