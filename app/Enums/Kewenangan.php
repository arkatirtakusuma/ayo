<?php

namespace App\Enums;

enum Kewenangan: string
{
    case KELURAHAN = 'KELURAHAN';
    case KECAMATAN = 'KECAMATAN';
    case SKPD = 'SKPD';
    case KOTA = 'KOTA';
}