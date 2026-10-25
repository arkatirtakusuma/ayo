<?php

namespace App\Models;

use App\Enums\AlasanMasukRekap;
use App\Enums\StatusRekapKota;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekapKota extends Model
{
    use BelongsToTenant;

    protected $table = 'rekap_kota';

    protected $fillable = [
        'id_usulan', 'alasan_masuk',
        'teks_usulan_snapshot', 'kode_ayo_snapshot', 'id_skpd_asal_snapshot',
        'snapshot_diperbarui', 'alasan_perbarui_snapshot',
        'layak_musrenbang_kota', 'alasan_kelayakan',
        'dikelompokkan_dengan', 'nama_kelompok', 'adalah_leader_kelompok',
        'ditandai_oleh', 'ditandai_pada', 'status',
    ];

    protected $casts = [
        'alasan_masuk' => AlasanMasukRekap::class,
        'status' => StatusRekapKota::class,
        'snapshot_diperbarui' => 'boolean',
        'layak_musrenbang_kota' => 'boolean',
        'adalah_leader_kelompok' => 'boolean',
        'ditandai_pada' => 'datetime',
    ];

    public function usulan(): BelongsTo
    {
        return $this->belongsTo(Usulan::class, 'id_usulan');
    }

    public function skpdAsal(): BelongsTo
    {
        return $this->belongsTo(Skpd::class, 'id_skpd_asal_snapshot');
    }

    public function kelompok(): BelongsTo
    {
        return $this->belongsTo(RekapKota::class, 'dikelompokkan_dengan');
    }

    public function penanda(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditandai_oleh');
    }
}