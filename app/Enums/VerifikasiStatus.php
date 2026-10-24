<?php

namespace App\Enums;

enum VerifikasiStatus: string
{
    case TERVERIFIKASI_NIK = 'TERVERIFIKASI_NIK';
    case TERVERIFIKASI_OTP = 'TERVERIFIKASI_OTP';
    case BELUM_TERVERIFIKASI = 'BELUM_TERVERIFIKASI';
}