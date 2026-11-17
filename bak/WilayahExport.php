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
            ->whereIn('level', ['KECAMATAN', 'KELURAHAN'])
            ->with('induk')
            ->orderByRaw("CASE WHEN level = 'KECAMATAN' THEN 1 ELSE 2 END")
            ->orderBy('nama')
            ->get()
            ->map(function($w) {
                return [
                    'level' => $w->level,
                    'kode' => $w->kode,
                    'nama' => $w->nama,
                    'nama_kecamatan' => $w->induk?->nama ?? '',
                    'status' => $w->aktif ? 'Aktif' : 'Non-Aktif',
                ];
            });
    }

    public function headings(): array
    {
        return ['level', 'kode', 'nama', 'nama_kecamatan', 'status'];
    }
}