<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;

class KamusPreviewImport implements WithHeadingRow, SkipsEmptyRows
{
    // Marker class — digunakan dengan Excel::toArray() untuk parse-only
}