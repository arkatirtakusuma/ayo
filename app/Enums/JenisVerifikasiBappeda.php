<?php

namespace App\Enums;

enum JenisVerifikasiBappeda: string
{
    case BUKTI = 'BUKTI';
    case PENOLAKAN = 'PENOLAKAN';
    case KEPUTUSAN = 'KEPUTUSAN';
    case PENGEMBALIAN = 'PENGEMBALIAN';
}