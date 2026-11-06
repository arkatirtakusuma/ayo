<?php

namespace App\Enums;

enum Role: string
{
    case WARGA = 'WARGA';
    case OP_KELURAHAN = 'OP_KELURAHAN';
    case OP_KECAMATAN = 'OP_KECAMATAN';
    case OP_SKPD = 'OP_SKPD';
    case BAPPEDA = 'BAPPEDA';
    case ADMIN = 'ADMIN';
    case EKSEKUTIF = 'EKSEKUTIF'; // Kepala Daerah / TAPD
    case DPR = 'DPR'; // Anggota Dewan

    public function label(): string
    {
        return match ($this) {
            self::WARGA => 'Warga',
            self::OP_KELURAHAN => 'Operator Kelurahan',
            self::OP_KECAMATAN => 'Operator Kecamatan',
            self::OP_SKPD => 'Operator SKPD',
            self::BAPPEDA => 'Bappeda',
            self::ADMIN => 'Administrator',
        };
    }

    public function isWarga(): bool
    {
        return $this === self::WARGA;
    }

    public function isOperator(): bool
    {
        return in_array($this, [
            self::OP_KELURAHAN,
            self::OP_KECAMATAN,
            self::OP_SKPD,
            self::BAPPEDA,
            self::ADMIN,
        ], true);
    }
}