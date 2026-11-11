<?php

namespace App\Enums;

enum SumberUsulan: string
{
    case WARGA = 'WARGA'; // <-- Tambahkan ini
    case KELURAHAN = 'KELURAHAN';
    case KECAMATAN = 'KECAMATAN';
    case POKIR = 'POKIR';
    case SKPD_INISIATIF = 'SKPD_INISIATIF';
}