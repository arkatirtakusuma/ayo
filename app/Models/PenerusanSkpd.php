<?php

namespace App\Models;

use App\Enums\AlasanPenolakan;
use App\Enums\AlasanPengembalian;
use App\Enums\StatusTanggapan;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenerusanSkpd extends Model
{
    use BelongsToTenant;

    protected $table = 'penerusan_skpd';

    protected $fillable = [
        'id_usulan', 'id_skpd', 'urutan', 'id_penerusan_induk',
        'tanggal_terus', 'sla_deadline',
        'perpanjangan_disetujui', 'tanggal_perpanjangan',
        'status_tanggapan', 'tanggal_tanggapan', 'uraian_tanggapan',
        'alasan_penolakan', 'catatan_penolakan', 'id_skpd_saran',
        'dikembalikan_pada', 'alasan_pengembalian', 'catatan_pengembalian',
    ];

    protected $casts = [
        'status_tanggapan' => StatusTanggapan::class,
        'alasan_penolakan' => AlasanPenolakan::class,
        'alasan_pengembalian' => AlasanPengembalian::class,
        'tanggal_terus' => 'datetime',
        'sla_deadline' => 'datetime',
        'tanggal_perpanjangan' => 'datetime',
        'tanggal_tanggapan' => 'datetime',
        'dikembalikan_pada' => 'datetime',
        'perpanjangan_disetujui' => 'boolean',
    ];

    public function usulan(): BelongsTo
    {
        return $this->belongsTo(Usulan::class, 'id_usulan');
    }

    public function skpd(): BelongsTo
    {
        return $this->belongsTo(Skpd::class, 'id_skpd');
    }

    public function skpdSaran(): BelongsTo
    {
        return $this->belongsTo(Skpd::class, 'id_skpd_saran');
    }

    public function induk(): BelongsTo
    {
        return $this->belongsTo(PenerusanSkpd::class, 'id_penerusan_induk');
    }

    public function buktiDukung(): HasMany
    {
        return $this->hasMany(BuktiDukung::class, 'id_penerusan')
            ->orderBy('versi');
    }

    public function pengajuanPerpanjangan(): HasMany
    {
        return $this->hasMany(PengajuanPerpanjangan::class, 'id_penerusan');
    }
}