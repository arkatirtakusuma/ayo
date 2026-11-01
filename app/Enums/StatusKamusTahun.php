<?php

namespace App\Enums;

enum StatusKamusTahun: string
{
    case DRAFT  = 'DRAFT';
    case OPEN   = 'OPEN';
    case CLOSED = 'CLOSED';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT  => 'Draft (belum dibuka)',
            self::OPEN   => 'Dibuka',
            self::CLOSED => 'Ditutup',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::DRAFT  => 'slate',
            self::OPEN   => 'emerald',
            self::CLOSED => 'amber',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::DRAFT  => 'pencil',
            self::OPEN   => 'unlock',
            self::CLOSED => 'lock',
        };
    }
}