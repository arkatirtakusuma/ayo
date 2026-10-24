<?php

namespace App\Enums;

enum JenisImport: string
{
    case KAMUS = 'KAMUS';
    case FORM_1 = 'FORM_1';
    case FORM_2_1 = 'FORM_2_1';
    case MASTER_WILAYAH = 'MASTER_WILAYAH';
    case MASTER_SKPD = 'MASTER_SKPD';
}