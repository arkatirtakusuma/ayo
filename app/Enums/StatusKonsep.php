<?php

namespace App\Enums;

enum StatusKonsep: string
{
    case DRAFT = 'DRAFT';
    case DISEPAKATI_FORUM = 'DISEPAKATI_FORUM';
    case DIVERIFIKASI_KECAMATAN = 'DIVERIFIKASI_KECAMATAN';
    case DIVERIFIKASI_BAPPEDA = 'DIVERIFIKASI_BAPPEDA';
    case DITOLAK = 'DITOLAK';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::DISEPAKATI_FORUM => 'Disepakati Forum',
            self::DIVERIFIKASI_KECAMATAN => 'Diverifikasi ' . label_wilayah(),
            self::DIVERIFIKASI_BAPPEDA => 'Diverifikasi Bappeda',
            self::DITOLAK => 'Ditolak',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::DRAFT => 'bg-slate-600 text-white',
            self::DISEPAKATI_FORUM => 'bg-blue-600 text-white',
            self::DIVERIFIKASI_KECAMATAN => 'bg-teal-600 text-white',
            self::DIVERIFIKASI_BAPPEDA => 'bg-emerald-600 text-white',
            self::DITOLAK => 'bg-red-600 text-white',
        };
    }

    public function bisaMintaPerbaikan(): bool
    {
        // Dari kecamatan: hanya DISEPAKATI_FORUM
        // Dari Bappeda: DISEPAKATI_FORUM atau DIVERIFIKASI_KECAMATAN
        return in_array($this, [
            self::DISEPAKATI_FORUM,
            self::DIVERIFIKASI_KECAMATAN,
        ], true);
    }
}