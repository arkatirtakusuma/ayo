<?php

namespace App\Models;

use App\Enums\HasilVerifikasiBappeda;
use App\Enums\JenisVerifikasiBappeda;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerifikasiBappeda extends Model
{
    use BelongsToTenant;

    protected $table = 'verifikasi_bappeda';

    protected $fillable = [
        'id_usulan', 'id_penerusan', 'id_bukti_dukung',
        'jenis', 'sla_deadline', 'hasil', 'catatan',
        'diverifikasi_oleh', 'diverifikasi_pada',
    ];

    protected $casts = [
        'jenis' => JenisVerifikasiBappeda::class,
        'hasil' => HasilVerifikasiBappeda::class,
        'sla_deadline' => 'datetime',
        'diverifikasi_pada' => 'datetime',
    ];

    public function usulan(): BelongsTo
    {
        return $this->belongsTo(Usulan::class, 'id_usulan');
    }

    public function penerusan(): BelongsTo
    {
        return $this->belongsTo(PenerusanSkpd::class, 'id_penerusan');
    }

    public function buktiDukung(): BelongsTo
    {
        return $this->belongsTo(BuktiDukung::class, 'id_bukti_dukung');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }
}