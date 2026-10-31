<?php

namespace App\Imports;

use App\Models\KategoriItem;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class KategoriImport implements ToModel, WithHeadingRow
{
    protected $tenantId;
    protected $tahun;
    protected $counter;

    public function __construct($tenantId, $tahun)
    {
        $this->tenantId = $tenantId;
        $this->tahun = $tahun;
        // Hitung jumlah awal untuk generate kode baru
        $this->counter = KategoriItem::where('tenant_id', $tenantId)->where('tahun_kamus', $tahun)->count() + 1;
    }

    // TAMBAHKAN RETURN TYPE DI SINI
    public function model(array $row): \Illuminate\Database\Eloquent\Model|array|null
    {
        if (empty($row['nama_kategori'])) return null;

        // Ambil nilai dari Excel dan ubah ke string
        $kodeRaw = isset($row['kode_kategori']) ? (string) $row['kode_kategori'] : null;
        $kode = trim($kodeRaw);

        if (empty($kode)) {
            // Cari angka tertinggi untuk generate otomatis
            $lastKat = KategoriItem::where('tenant_id', $this->tenantId)
                ->where('tahun_kamus', $this->tahun)
                ->whereRaw("kode_kategori ~ '^[0-9]+$'")
                ->orderByRaw('CAST(kode_kategori AS INTEGER) DESC')
                ->first();
                
            $nextNum = $lastKat ? ((int)$lastKat->kode_kategori + 1) : $this->counter;
            $kode = str_pad($nextNum, 2, '0', STR_PAD_LEFT);
        } else {
            // Jika dari Excel terbaca "1.0", kita ubah jadi "1"
            if (is_numeric($kode)) {
                $kode = (string) (int) $kode; 
            }
            // Lalu ubah "1" menjadi "01"
            $kode = str_pad($kode, 2, '0', STR_PAD_LEFT);
        }

        // Cek status aktif (bisa berupa 1, 0, true, false)
        $aktif = isset($row['aktif']) ? (bool)$row['aktif'] : true;

        return KategoriItem::updateOrCreate(
            [
                'tenant_id' => $this->tenantId,
                'tahun_kamus' => $this->tahun,
                'kode_kategori' => $kode, // Kunci pencarian
            ],
            [
                'nama_kategori' => $row['nama_kategori'],
                'aktif' => $aktif,
                'id_sub_kegiatan' => null,
            ]
        );
    }
}