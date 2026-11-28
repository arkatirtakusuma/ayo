<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class KonfigurasiSiklus extends Model
{
    use BelongsToTenant;

    protected $table = 'konfigurasi_siklus';

    protected $fillable = [
        'tahun_siklus', 'mode_pagu', 'window_mulai', 'window_akhir',
        'cut_off_rekap', 'tanggal_musrenbang_kota',
        'sla_verifikasi_kelurahan', 'sla_terus_kecamatan', 'sla_terus_skpd',
        'sla_tanggapan_skpd', 'sla_verifikasi_bappeda', 'sla_keputusan_bappeda',
        'durasi_perpanjangan', 'maks_perpanjangan',
        'durasi_perbaikan_bukti', 'maks_perbaikan_bukti',
        'status', 'berlaku_mulai', 'dibuat_oleh',
        'nama_opd', 'alamat_opd', 'nama_pejabat', 'nip_pejabat', 'tempat_ttd',
    ];

    protected $casts = [
        'window_mulai' => 'date',
        'window_akhir' => 'date',
        'cut_off_rekap' => 'date',
        'tanggal_musrenbang_kota' => 'date',
        'berlaku_mulai' => 'date',
    ];

    public function logs(): HasMany
    {
        return $this->hasMany(KonfigurasiLog::class, 'id_konfigurasi');
    }

    public function notifikasi(): HasOne
    {
        return $this->hasOne(KonfigurasiNotifikasi::class, 'id_konfigurasi');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /**
     * Ambil konfigurasi aktif untuk tenant saat ini.
     */
    public static function aktif(): ?self
    {
        return static::where('status', 'AKTIF')
            ->orderByDesc('tahun_siklus')
            ->first();
    }

    /**
     * Ambil konfigurasi untuk tahun tertentu.
     */
    public static function untukTahun(int $tahun): ?self
    {
        return static::where('tahun_siklus', $tahun)->first();
    }
}