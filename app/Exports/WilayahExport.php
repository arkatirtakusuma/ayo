<?php

namespace App\Exports;

use App\Models\Wilayah;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class WilayahExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    protected $tenantId;

    public function __construct($tenantId)
    {
        $this->tenantId = $tenantId;
    }

    public function collection(): \Illuminate\Support\Enumerable
    {
        return Wilayah::where('tenant_id', $this->tenantId)
            ->whereIn('level', ['KECAMATAN', 'KELURAHAN', 'KAMPUNG'])
            ->with(['induk.induk'])
            ->orderByRaw("CASE WHEN level = 'KECAMATAN' THEN 1 WHEN level = 'KELURAHAN' THEN 2 ELSE 3 END")
            ->orderBy('nama')
            ->get()
            ->map(function($w) {
                $namaKecamatan = null;
                $namaKelurahan = null;
                
                if ($w->level === 'KELURAHAN') {
                    $namaKecamatan = $w->induk?->nama;
                } elseif ($w->level === 'KAMPUNG') {
                    $namaKelurahan = $w->induk?->nama;
                    $namaKecamatan = $w->induk?->induk?->nama;
                }

                return [
                    'level' => $w->level,
                    'kode' => $w->kode,
                    'nama' => $w->nama,
                    'nama_kecamatan' => $namaKecamatan ?? '',
                    'nama_kelurahan' => $namaKelurahan ?? '',
                    'status' => $w->aktif ? 'Aktif' : 'Non-Aktif',
                ];
            });
    }

    public function headings(): array
    {
        return ['level', 'kode', 'nama', 'nama_kecamatan', 'nama_kelurahan', 'status'];
    }
}