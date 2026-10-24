<?php

namespace App\Enums;

enum EntitasAudit: string
{
    case USULAN = 'USULAN';
    case PENERUSAN_SKPD = 'PENERUSAN_SKPD';
    case BUKTI_DUKUNG = 'BUKTI_DUKUNG';
    case VERIFIKASI_BAPPEDA = 'VERIFIKASI_BAPPEDA';
    case PENOLAKAN = 'PENOLAKAN';
    case REKAP_KOTA = 'REKAP_KOTA';
    case KONFIGURASI_SIKLUS = 'KONFIGURASI_SIKLUS';
    case KAMUS = 'KAMUS';
    case USER = 'USER';
}