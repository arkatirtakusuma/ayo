<?php

namespace App\Enums;

enum LokasiSumber: string
{
    case OTOMATIS = 'OTOMATIS';
    case MANUAL_OPERATOR = 'MANUAL_OPERATOR';
    case TIDAK_TERSEDIA = 'TIDAK_TERSEDIA';
}