<?php

namespace App\Enums;

enum AlasanPenolakan: string
{
    case BUKAN_KEWENANGAN = 'BUKAN_KEWENANGAN';
    case DI_LUAR_WILAYAH = 'DI_LUAR_WILAYAH';
    case SUDAH_ADA_PROGRAM = 'SUDAH_ADA_PROGRAM';
    case DATA_TIDAK_LENGKAP = 'DATA_TIDAK_LENGKAP';
    case DUPLIKAT = 'DUPLIKAT';
    case LAINNYA = 'LAINNYA';
}