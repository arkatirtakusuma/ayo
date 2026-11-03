<?php

namespace App\Enums;

enum StatusUsulan: string
{
    case USULAN_BARU = 'USULAN_BARU';
    case DIVERIFIKASI = 'DIVERIFIKASI';
    case KEWENANGAN_KELURAHAN = 'KEWENANGAN_KELURAHAN';
    case DITERUSKAN_KE_KECAMATAN = 'DITERUSKAN_KE_KECAMATAN';
    case KEWENANGAN_KECAMATAN = 'KEWENANGAN_KECAMATAN';
    case DITERUSKAN_KE_SKPD = 'DITERUSKAN_KE_SKPD';
    case PERPANJANGAN_SLA = 'PERPANJANGAN_SLA';
    case DITINDAKLANJUTI = 'DITINDAKLANJUTI';
    case BUKTI_PERLU_PERBAIKAN = 'BUKTI_PERLU_PERBAIKAN';
    case DITOLAK_KELURAHAN = 'DITOLAK_KELURAHAN';
    case DITOLAK_KECAMATAN = 'DITOLAK_KECAMATAN';
    case DITOLAK_SKPD = 'DITOLAK_SKPD';
    case DIKEMBALIKAN_KE_KECAMATAN = 'DIKEMBALIKAN_KE_KECAMATAN';
    case DITANGGAPI_BELUM_TINDAK = 'DITANGGAPI_BELUM_TINDAK';
    case LEWAT_SLA = 'LEWAT_SLA';
    case DITUNDA_SIKLUS_BERIKUT = 'DITUNDA_SIKLUS_BERIKUT';
    case MASUK_REKAP_KOTA = 'MASUK_REKAP_KOTA';
    case SELESAI = 'SELESAI';
    case DIARSIPKAN = 'DIARSIPKAN';
    case DIKEMBALIKAN_KE_KELURAHAN = 'DIKEMBALIKAN_KE_KELURAHAN';
    case DIKEMBALIKAN_KE_WARGA = 'DIKEMBALIKAN_KE_WARGA';

    public function label(): string
    {
        return match ($this) {
            self::USULAN_BARU => 'Usulan Baru',
            self::DIVERIFIKASI => 'Diverifikasi',
            self::KEWENANGAN_KELURAHAN => 'Kewenangan Kelurahan',
            self::DITERUSKAN_KE_KECAMATAN => 'Diteruskan ke Kecamatan',
            self::KEWENANGAN_KECAMATAN => 'Kewenangan Kecamatan',
            self::DIKEMBALIKAN_KE_KELURAHAN => 'Dikembalikan ke Kelurahan',
            self::DITERUSKAN_KE_SKPD => 'Diteruskan ke SKPD',
            self::PERPANJANGAN_SLA => 'Perpanjangan SLA',
            self::DITINDAKLANJUTI => 'Ditindaklanjuti',
            self::BUKTI_PERLU_PERBAIKAN => 'Bukti Perlu Perbaikan',
            self::DITOLAK_KELURAHAN => 'Ditolak Kelurahan',
            self::DITOLAK_KECAMATAN => 'Ditolak Kecamatan',
            self::DITOLAK_SKPD => 'Ditolak SKPD',
            self::DIKEMBALIKAN_KE_KECAMATAN => 'Dikembalikan ke Kecamatan',
            self::DITANGGAPI_BELUM_TINDAK => 'Ditanggapi (Belum Ditindak)',
            self::LEWAT_SLA => 'Lewat SLA',
            self::DITUNDA_SIKLUS_BERIKUT => 'Ditunda Siklus Berikut',
            self::MASUK_REKAP_KOTA => 'Masuk Rekap Kota',
            self::SELESAI => 'Selesai',
            self::DIARSIPKAN => 'Diarsipkan',
            self::DIKEMBALIKAN_KE_WARGA => 'Dikembalikan ke Warga (Perlu Perbaikan)',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [
            self::SELESAI,
            self::DIARSIPKAN,
            self::DITOLAK_KELURAHAN,
            self::DITOLAK_KECAMATAN,
            self::DITOLAK_SKPD,
        ]);
    }

    public function tahap(): int
    {
        return match ($this) {
            self::USULAN_BARU => 1,
            self::DIVERIFIKASI, self::KEWENANGAN_KELURAHAN => 2,
            self::DITERUSKAN_KE_KECAMATAN, self::KEWENANGAN_KECAMATAN,
            self::DITERUSKAN_KE_SKPD, self::PERPANJANGAN_SLA => 3,
            self::DITINDAKLANJUTI, self::DITANGGAPI_BELUM_TINDAK,
            self::BUKTI_PERLU_PERBAIKAN => 4,
            self::SELESAI => 5,
            default => 0,
        };
    }
    
    public function adalahFinal(): bool
    {
        return in_array($this, [
            self::SELESAI, self::DIARSIPKAN,
            self::DITOLAK_KELURAHAN, self::DITOLAK_KECAMATAN, self::DITOLAK_SKPD,
        ], true);
    }
    
    public function labelTahap(): string
    {
        return match ($this->tahap()) {
            1 => 'Diterima',
            2 => 'Diverifikasi',
            3 => 'Diteruskan',
            4 => 'Ditanggapi',
            5 => 'Selesai',
            default => 'Status Khusus',
        };
    }
}