<?php

namespace App\Exports;

use App\Models\Skpd;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class SkpdExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    protected $tenantId;

    public function __construct($tenantId)
    {
        $this->tenantId = $tenantId;
    }

    public function collection(): \Illuminate\Support\Enumerable
    {
        return Skpd::where('tenant_id', $this->tenantId)
            ->orderBy('nama')
            ->get()
            ->map(function($s) {
                return [
                    'nama' => $s->nama,
                    'singkatan' => $s->singkatan ?? '',
                    'status' => $s->aktif ? 'Aktif' : 'Non-Aktif',
                ];
            });
    }

    public function headings(): array
    {
        return ['nama', 'singkatan', 'status'];
    }
}