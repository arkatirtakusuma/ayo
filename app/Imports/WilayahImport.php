<?php

namespace App\Imports;

use App\Models\Wilayah;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class WilayahImport implements ToModel, WithHeadingRow
{
    protected $tenantId;

    public function __construct($tenantId)
    {
        $this->tenantId = $tenantId;
    }

    public function model(array $row)
    {
        // Format Excel harus memiliki kolom: level, nama, nama_kecamatan
        // level diisi 'KECAMATAN' atau 'KELURAHAN'
        
        $idInduk = null;

        // Jika levelnya KELURAHAN, cari ID Kecamatan yang namanya sesuai di kolom 'nama_kecamatan'
        if (strtoupper($row['level']) === 'KELURAHAN' && !empty($row['nama_kecamatan'])) {
            $kecamatan = Wilayah::where('level', 'KECAMATAN')
                ->where('nama', 'ilike', $row['nama_kecamatan'])
                ->where('tenant_id', $this->tenantId)
                ->first();
            
            if ($kecamatan) {
                $idInduk = $kecamatan->id;
            }
        }

        // Jika file Excel tidak punya kolom 'kode', buatkan otomatis
        $kode = $row['kode'] ?? null;
        if (empty($kode)) {
            $kode = strtoupper($row['level']) === 'KECAMATAN' 
                ? 'KEC-' . strtoupper(substr(uniqid(), -5)) 
                : 'KEL-' . strtoupper(substr(uniqid(), -5));
        }

        return new Wilayah([
            'tenant_id' => $this->tenantId,
            'level'     => strtoupper($row['level']),
            'kode'      => $kode, // <-- Tambahkan ini
            'nama'      => $row['nama'],
            'id_induk'  => $idInduk,
        ]);
    }
}