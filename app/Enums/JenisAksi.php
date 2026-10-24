<?php

namespace App\Enums;

enum JenisAksi: string
{
    case CREATE = 'CREATE';
    case UPDATE = 'UPDATE';
    case DELETE = 'DELETE';
    case LOGIN = 'LOGIN';
    case LOGOUT = 'LOGOUT';
    case LIHAT_GEOTAG = 'LIHAT_GEOTAG';
    case IMPORT = 'IMPORT';
    case EXPORT = 'EXPORT';
    case VERIFIKASI = 'VERIFIKASI';
    case TOLAK = 'TOLAK';
    case KEMBALIKAN = 'KEMBALIKAN';
    case PERPANJANGAN = 'PERPANJANGAN';
}