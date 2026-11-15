<?php

namespace App\Enums;

enum PurposeOtp: string
{
    case LOGIN_NIK = 'LOGIN_NIK';
    case LOGIN_HP = 'LOGIN_HP';
    case LOGIN_EMAIL = 'LOGIN_EMAIL';
    case REGISTER = 'REGISTER';
    case VERIFIKASI = 'VERIFIKASI';

    /**
     * Label ramah pengguna (untuk UI, log, atau email).
     */
    public function label(): string
    {
        return match ($this) {
            self::LOGIN_NIK => 'Login via NIK',
            self::LOGIN_HP => 'Login via Nomor HP',
            self::LOGIN_EMAIL => 'Login via Email',
            self::REGISTER => 'Pendaftaran Akun',
            self::VERIFIKASI => 'Verifikasi Akun',
        };
    }
}