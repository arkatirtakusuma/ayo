<?php

namespace App\Enums;

enum StatusImport: string
{
    case PREVIEW = 'PREVIEW';
    case COMMITTED = 'COMMITTED';
    case ROLLED_BACK = 'ROLLED_BACK';
    case FAILED = 'FAILED';
}