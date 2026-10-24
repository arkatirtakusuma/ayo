<?php

namespace App\Enums;

enum AlasanMasukRekap: string
{
    case DITOLAK_SKPD = 'DITOLAK_SKPD';
    case LEWAT_SLA = 'LEWAT_SLA';
    case DITANGGAPI_BELUM_TINDAK = 'DITANGGAPI_BELUM_TINDAK';
    case STRATEGIS_LINTAS_WILAYAH = 'STRATEGIS_LINTAS_WILAYAH';
}