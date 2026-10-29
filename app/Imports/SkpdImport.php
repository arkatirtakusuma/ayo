<?php

namespace App\Imports;

use App\Models\Skpd;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SkpdImport implements ToModel, WithHeadingRow
{
    protected $tenantId;

    public function __construct($tenantId)
    {
        $this->tenantId = $tenantId;
    }

    public function model(array $row)
    {
        // Lewati baris jika kolom 'nama' kosong
        if (empty($row['nama'])) {
            return null;
        }

        return new Skpd([
            'tenant_id' => $this->tenantId,
            'nama'      => $row['nama'],
            'singkatan' => $row['singkatan'] ?? null,
            'aktif'     => true,
        ]);
    }
}