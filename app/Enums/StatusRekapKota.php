<?php

namespace App\Enums;

enum StatusRekapKota: string
{
    case BARU = 'BARU';
    case DIBAHAS = 'DIBAHAS'; // ✅ Perbaikan typo
    case DIPUTUSKAN = 'DIPUTUSKAN';
    case DITOLAK = 'DITOLAK';
    case SELESAI = 'SELESAI';
    case DIARSIPKAN = 'DIARSIPKAN';
}