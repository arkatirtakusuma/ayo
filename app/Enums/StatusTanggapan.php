<?php

namespace App\Enums;

enum StatusTanggapan: string
{
    case MENUNGGU = 'MENUNGGU';
    case DITINDAKLANJUTI = 'DITINDAKLANJUTI';
    case DITANGGAPI = 'DITANGGAPI';
    case DITOLAK = 'DITOLAK';
    case DIKEMBALIKAN = 'DIKEMBALIKAN';
    case LEWAT_SLA = 'LEWAT_SLA';
}