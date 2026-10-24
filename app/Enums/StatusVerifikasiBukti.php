<?php

namespace App\Enums;

enum StatusVerifikasiBukti: string
{
    case MENUNGGU = 'MENUNGGU';
    case VALID = 'VALID';
    case PERLU_PERBAIKAN = 'PERLU_PERBAIKAN';
    case TIDAK_VALID = 'TIDAK_VALID';
}