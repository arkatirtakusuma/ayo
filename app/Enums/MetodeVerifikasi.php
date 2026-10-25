<?php

namespace App\Enums;

enum MetodeVerifikasi: string
{
    case NIK = 'NIK';
    case OTP = 'OTP';
    case BELUM = 'BELUM';

    public function label(): string
    {
        return match ($this) {
            self::NIK => 'Terverifikasi NIK',
            self::OTP => 'Terverifikasi OTP',
            self::BELUM => 'Belum Terverifikasi',
        };
    }

    public function sudahTerverifikasi(): bool
    {
        return $this !== self::BELUM;
    }
}