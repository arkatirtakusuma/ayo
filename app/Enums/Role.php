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
    case EKSEKUTIF = 'EKSEKUTIF';
    case DPR = 'DPR';

    public function label(): string
    {
        return match ($this) {
            self::WARGA => 'Warga',
            self::OP_KELURAHAN => 'Operator Kelurahan',
            self::OP_KECAMATAN => 'Operator Kecamatan',
            self::OP_SKPD => 'Operator SKPD',
            self::BAPPEDA => 'Bappeda',
            self::ADMIN => 'Administrator',
            self::EKSEKUTIF => 'Eksekutif (Kepala Daerah/TAPD)', // Tambahan
            self::DPR => 'Anggota DPR', // Tambahan
        };
    }

    public function isWarga(): bool
    {
        return $this === self::WARGA;
    }

    /**
     * Cek apakah user adalah operator (memiliki akses ke dashboard operator).
     */
    public function isOperator(): bool
    {
        return in_array($this, [
            self::OP_KELURAHAN,
            self::OP_KECAMATAN,
            self::OP_SKPD,
            self::BAPPEDA,
            self::ADMIN,
            self::EKSEKUTIF, // Eksekutif juga masuk ke panel operator
            self::DPR,       // DPR juga masuk ke panel operator
        ], true);
    }

    /**
     * Cek apakah user adalah Eksekutif atau DPR (untuk Dashboard Eksekutif).
     */
    public function isEksekutif(): bool
    {
        return in_array($this, [self::EKSEKUTIF, self::DPR], true);
    }
}