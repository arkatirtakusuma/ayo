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
            ->with(['visiMisi', 'sasaranSekunder']) 
            ->orderBy('kode_kategori')
            ->get()
            ->map(function($kat) {
                
                // Kumpulkan kode sasaran sekunder (dipisah koma)
                $kodeSekunder = '';
                if ($kat->sasaranSekunder && $kat->sasaranSekunder->count() > 0) {
                    $kodeSekunder = $kat->sasaranSekunder->pluck('kode')->filter()->implode(', ');
                }

                return [
                    'kode_kategori'      => $kat->kode_kategori,
                    'nama_kategori'      => $kat->nama_kategori,
                    'kode_sasaran_utama' => $kat->visiMisi->kode ?? '', 
                    'sasaran_sekunder'   => $kodeSekunder,
                    'aktif'              => $kat->aktif ? '1' : '0',
                ];
            });
    }

    public function headings(): array
    {
        return [
            'kode_kategori',
            'nama_kategori',
            'kode_sasaran_utama', // Wajib diisi jika ingin terhubung ke Sasaran
            'sasaran_sekunder',   // Isi koma (,) jika lebih dari satu
            'aktif',              // 1 atau 0
        ];
    }
}