<?php

namespace App\Imports;

use App\Models\Wilayah;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class WilayahImport implements ToModel, WithHeadingRow
{
    protected $tenantId;
    protected $kecCounter;
    protected $kelCounter;

    public function __construct($tenantId)
    {
        $this->tenantId = $tenantId;
        
        // Hitung jumlah awal untuk generate kode
        $this->kecCounter = Wilayah::where('tenant_id', $tenantId)->where('level', 'KECAMATAN')->count() + 1;
        $this->kelCounter = Wilayah::where('tenant_id', $tenantId)->where('level', 'KELURAHAN')->count() + 1;
    }

    // 1. Tambahkan Return Type di sini agar kompatibel dengan PHP 8.3
    public function model(array $row): \Illuminate\Database\Eloquent\Model|array|null
    {
        // Pastikan kolom nama dan level ada
        if (empty($row['nama']) || empty($row['level'])) {
            return null; 
        }

        $level = strtoupper($row['level']);
        $idInduk = null;

        // 2. Cari ID Kecamatan (Induk) jika baris ini adalah KELURAHAN
        if ($level === 'KELURAHAN' && !empty($row['nama_kecamatan'])) {
            $kecamatan = Wilayah::where('level', 'KECAMATAN')
                ->where('nama', 'ilike', $row['nama_kecamatan'])
                ->where('tenant_id', $this->tenantId)
                ->first();
            
            if ($kecamatan) {
                $idInduk = $kecamatan->id;
            }
        }

        // 3. Generate Kode jika di Excel kolomnya kosong
        $kode = isset($row['kode']) ? trim((string)$row['kode']) : null;
        
        if (empty($kode)) {
            if ($level === 'KECAMATAN') {
                $kode = 'KEC-' . str_pad($this->kecCounter++, 3, '0', STR_PAD_LEFT);
            } else {
                $kode = 'KEL-' . str_pad($this->kelCounter++, 3, '0', STR_PAD_LEFT);
            }
        }

        // 4. Simpan / Update ke Database
        return Wilayah::updateOrCreate(
            [
                'tenant_id' => $this->tenantId,
                'nama' => $row['nama'],
                'level' => $level,
            ],
            [
                'kode' => $kode,
                'id_induk' => $idInduk,
                'aktif' => true,
            ]
        );
    }
}