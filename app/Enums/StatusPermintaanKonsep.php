<?php

namespace App\Enums;

enum StatusPermintaanKonsep: string
{
    case MENUNGGU = 'MENUNGGU';
    case SEDANG_DIPERBAIKI = 'SEDANG_DIPERBAIKI';
    case DIPERBAIKI = 'DIPERBAIKI';
    case SELESAI = 'SELESAI';
    case DIBATALKAN = 'DIBATALKAN';

    public function label(): string
    {
        return match ($this) {
            self::MENUNGGU => 'Menunggu Perbaikan',
            self::SEDANG_DIPERBAIKI => 'Sedang Diperbaiki',
            self::DIPERBAIKI => 'Sudah Diperbaiki — Menunggu Verifikasi',
            self::SELESAI => 'Selesai',
            self::DIBATALKAN => 'Dibatalkan',
        };
    }

    public function isAktif(): bool
    {
        return in_array($this, [
            self::MENUNGGU,
            self::SEDANG_DIPERBAIKI,
            self::DIPERBAIKI,
        ], true);
    }
}