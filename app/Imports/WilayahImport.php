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
    protected $kmpCounter;

    public function __construct($tenantId)
    {
        $this->tenantId = $tenantId;
        $this->kecCounter = Wilayah::where('tenant_id', $tenantId)->where('level', 'KECAMATAN')->count() + 1;
        $this->kelCounter = Wilayah::where('tenant_id', $tenantId)->where('level', 'KELURAHAN')->count() + 1;
        $this->kmpCounter = Wilayah::where('tenant_id', $tenantId)->where('level', 'KAMPUNG')->count() + 1;
    }

    public function model(array $row): \Illuminate\Database\Eloquent\Model|array|null
    {
        if (empty($row['nama']) || empty($row['level'])) {
            return null; 
        }

        $level = strtoupper($row['level']);
        $idInduk = null;

        if ($level === 'KELURAHAN' && !empty($row['nama_kecamatan'])) {
            $kecamatan = Wilayah::where('level', 'KECAMATAN')
                ->where('nama', 'ilike', $row['nama_kecamatan'])
                ->where('tenant_id', $this->tenantId)
                ->first();
            if ($kecamatan) $idInduk = $kecamatan->id;
        } elseif ($level === 'KAMPUNG' && !empty($row['nama_kelurahan'])) {
            $kelurahan = Wilayah::where('level', 'KELURAHAN')
                ->where('nama', 'ilike', $row['nama_kelurahan'])
                ->where('tenant_id', $this->tenantId)
                ->first();
            if ($kelurahan) $idInduk = $kelurahan->id;
        }

        $kode = isset($row['kode']) ? trim((string)$row['kode']) : null;
        
        if (empty($kode)) {
            if ($level === 'KECAMATAN') {
                $kode = 'KEC-' . str_pad($this->kecCounter++, 3, '0', STR_PAD_LEFT);
            } elseif ($level === 'KELURAHAN') {
                $kode = 'KEL-' . str_pad($this->kelCounter++, 3, '0', STR_PAD_LEFT);
            } else {
                $kode = 'KMP-' . str_pad($this->kmpCounter++, 3, '0', STR_PAD_LEFT);
            }
        }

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