<?php

namespace App\Enums;

enum StatusRekapKota: string
{
    case BARU = 'BARU';
    case DIPUTUSKAN = 'DIPUTUSKAN';
    case DIBahas = 'DIBahas';
    case SELESAI = 'SELESAI';
    case DIARSIPKAN = 'DIARSIPKAN';
}