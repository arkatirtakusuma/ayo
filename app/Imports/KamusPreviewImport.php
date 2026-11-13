<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class KamusPreviewImport implements Import, WithHeadingRow
{
    // Kelas ini sengaja dibiarkan kosong.
    // Fungsinya hanya sebagai "penanda" (marker) agar Excel::toArray()
    // bisa membaca file dan mengembalikan array dengan nama kolom (heading) sebagai key.
}