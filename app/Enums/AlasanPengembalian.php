<?php

namespace App\Enums;

enum AlasanPengembalian: string
{
    case SALAH_KIRIM_SKPD = 'SALAH_KIRIM_SKPD';
    case KATEGORI_TIDAK_SESUAI = 'KATEGORI_TIDAK_SESUAI';
    case BUKAN_KEWENANGAN_SKPD = 'BUKAN_KEWENANGAN_SKPD';
    case LAINNYA = 'LAINNYA';
}