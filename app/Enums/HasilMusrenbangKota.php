<?php

namespace App\Enums;

enum HasilMusrenbangKota: string
{
    case MASUK_APBD = 'MASUK_APBD';
    case ASPIRASI_DPRD = 'ASPIRASI_DPRD';
    case DITUNDA = 'DITUNDA';
    case DITOLAK_MUSRENBANG = 'DITOLAK_MUSRENBANG';
    case TIDAK_LAYAK = 'TIDAK_LAYAK'; // ✅ TAMBAHKAN INI

    public function label(): string
    {
        return match($this) {
            self::MASUK_APBD => 'Masuk APBD Murni',
            self::ASPIRASI_DPRD => 'Menjadi Aspirasi DPRD',
            self::DITUNDA => 'Ditunda / Prioritas Tahun Depan',
            self::DITOLAK_MUSRENBANG => 'Ditolak Forum Musrenbang',
            self::TIDAK_LAYAK => 'Tidak Layak / Ditolak Bappeda', // ✅
        };
    }
}