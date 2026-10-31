<?php

namespace App\Exports;

use App\Models\KategoriItem;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class KategoriExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    protected $tenantId;
    protected $tahun;

    public function __construct($tenantId, $tahun)
    {
        $this->tenantId = $tenantId;
        $this->tahun = $tahun;
    }

    public function collection(): \Illuminate\Support\Enumerable
    {
        return KategoriItem::where('tenant_id', $this->tenantId)
            ->where('tahun_kamus', $this->tahun)
            ->orderBy('nama_kategori')
            ->get()
            ->map(function($kat) {
                return [
                    'kode_kategori' => $kat->kode_kategori,
                    'nama_kategori' => $kat->nama_kategori,
                    'aktif' => $kat->aktif ? '1' : '0',
                ];
            });
    }

    public function headings(): array
    {
        return [
            'kode_kategori', // Kunci untuk update (biarkan kosong jika ingin tambah baru)
            'nama_kategori',
            'aktif'          // Isi 1 (Aktif) atau 0 (Non-Aktif)
        ];
    }
}