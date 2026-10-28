<?php

namespace App\Enums;

enum JenisPermintaanKonsep: string
{
    case TEMA = 'TEMA';
    case KAMPUNG = 'KAMPUNG';
    case LOKASI = 'LOKASI';
    case LAINNYA = 'LAINNYA';

    public function label(): string
    {
        return match ($this) {
            self::TEMA => 'Tema Utama Kelurahan',
            self::KAMPUNG => 'Konsep Kampung',
            self::LOKASI => 'Lokasi Prioritas',
            self::LAINNYA => 'Lainnya',
        };
    }
}