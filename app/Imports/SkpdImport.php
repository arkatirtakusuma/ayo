<?php

namespace App\Imports;

use App\Models\Skpd;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SkpdImport implements ToModel, WithHeadingRow
{
    protected $tenantId;
    protected $currentKodeNumber;

    public function __construct($tenantId)
    {
        $this->tenantId = $tenantId;
        
        // Cari angka tertinggi dari kode SKPD yang sudah ada (misal SKPD-028 -> ambil angka 28)
        // Fungsi SUBSTRING(kode FROM 6) mengambil teks setelah 'SKPD-'
        $maxKode = Skpd::where('tenant_id', $this->tenantId)
            ->where('kode', 'like', 'SKPD-%')
            ->selectRaw('MAX(CAST(SUBSTRING(kode FROM 6) AS INTEGER)) as max_num')
            ->value('max_num');

        $this->currentKodeNumber = $maxKode ?? 0;
    }

    public function model(array $row): \Illuminate\Database\Eloquent\Model|array|null
    {
        // Lewati baris jika nama kosong
        if (empty($row['nama'])) {
            return null;
        }

        // Cek apakah SKPD dengan nama ini sudah ada
        $skpd = Skpd::where('tenant_id', $this->tenantId)
            ->where('nama', 'ilike', $row['nama'])
            ->first();

        if ($skpd) {
            // Jika sudah ada, update singkatan dan status aktifnya
            $skpd->update([
                'singkatan' => $row['singkatan'] ?? $skpd->singkatan,
                'aktif' => isset($row['aktif']) ? (bool)$row['aktif'] : $skpd->aktif,
            ]);
            return $skpd;
        }

        // Jika belum ada, buat SKPD baru dengan urutan yang PASTI aman dari duplikat
        $this->currentKodeNumber++;
        $kode = 'SKPD-' . str_pad($this->currentKodeNumber, 3, '0', STR_PAD_LEFT);

        return new Skpd([
            'tenant_id' => $this->tenantId,
            'kode'      => $kode,
            'nama'      => $row['nama'],
            'singkatan' => $row['singkatan'] ?? null,
            'aktif'     => isset($row['aktif']) ? (bool)$row['aktif'] : true,
        ]);
    }
}