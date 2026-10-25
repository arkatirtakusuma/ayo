<?php

namespace App\Enums;

enum PurposeOtp: string
{
    case LOGIN_NIK = 'LOGIN_NIK';
    case LOGIN_HP = 'LOGIN_HP';
    case REGISTER = 'REGISTER';
    case VERIFIKASI = 'VERIFIKASI';
}