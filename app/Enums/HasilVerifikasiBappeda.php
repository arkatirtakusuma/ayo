<?php

namespace App\Enums;

enum HasilVerifikasiBappeda: string
{
    case VALID = 'VALID';
    case PERLU_PERBAIKAN = 'PERLU_PERBAIKAN';
    case TIDAK_VALID = 'TIDAK_VALID';
    case DITERUSKAN = 'DITERUSKAN';
    case REKAP_KOTA = 'REKAP_KOTA';
}