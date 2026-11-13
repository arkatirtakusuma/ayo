<?php

namespace App\Exports;

use App\Models\ItemKamusUsulan;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class KamusExport implements FromCollection, WithHeadings, ShouldAutoSize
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
        return ItemKamusUsulan::where('tenant_id', $this->tenantId)
            ->where('tahun_kamus', $this->tahun)
            ->with(['kategori', 'kriteria.skpdPelaksana'])
            ->orderBy('id_kategori_item')
            ->orderBy('urutan_dalam_kategori')
            ->get()
            ->map(function($item) {
                $krit = $item->kriteria->first(); // Ambil kriteria default
                return [
                    'kode' => $item->kode, // Kunci untuk update (jika kosong berarti data baru)
                    'tahun_kamus' => $item->tahun_kamus,
                    'nama_item' => $item->nama_item,
                    'keywords' => $item->keywords, // <-- TAMBAHKAN INI
                    'nama_kategori' => $item->kategori?->nama_kategori ?? '',
                    'definisi_operasional' => $item->definisi_operasional,
                    'syarat_ketentuan' => $item->syarat_ketentuan,
                    'satuan' => $item->satuan,
                    'harga_satuan_min' => $item->harga_satuan_min,
                    'harga_satuan_max' => $item->harga_satuan_max,
                    'harga_satuan_teks' => $item->harga_satuan_teks,
                    'status_perubahan' => $item->status_perubahan,
                    'kewenangan' => $krit?->kewenangan_hasil?->value ?? '',
                    'singkatan_skpd' => $krit?->skpdPelaksana?->singkatan ?? '',
                    'aktif' => $item->aktif ? '1' : '0',
                ];
            });
    }

    public function headings(): array
    {
        return [
            'kode', 'tahun_kamus', 'nama_item', 'keywords', 'nama_kategori', // <-- TAMBAHKAN 'keywords'
            'definisi_operasional', 'syarat_ketentuan', 'satuan', 
            'harga_satuan_min', 'harga_satuan_max', 'harga_satuan_teks',
            'status_perubahan', 'kewenangan', 'singkatan_skpd', 'aktif'
        ];
    }
}