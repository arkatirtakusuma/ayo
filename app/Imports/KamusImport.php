<?php

namespace App\Imports;

use App\Models\ItemKamusUsulan;
use App\Models\KategoriItem;
use App\Models\Skpd;
use App\Models\ItemKriteriaKewenangan;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class KamusImport implements ToModel, WithHeadingRow
{
    protected $tenantId;
    protected $tahun;

    public function __construct($tenantId, $tahun)
    {
        $this->tenantId = $tenantId;
        $this->tahun = $tahun;
    }

    // Tambahkan return type agar tidak error di PHP 8.3
    public function model(array $row): \Illuminate\Database\Eloquent\Model|array|null
    {
        if (empty($row['nama_item'])) return null;

        // 1. Cari Kategori berdasarkan nama
        $kategori = KategoriItem::where('tenant_id', $this->tenantId)
            ->where('tahun_kamus', $this->tahun)
            ->where('nama_kategori', 'ilike', $row['nama_kategori'])
            ->first();

        // 2. Cari SKPD (jika ada)
        $skpdId = null;
        if (!empty($row['singkatan_skpd'])) {
            $skpdId = Skpd::where('tenant_id', $this->tenantId)->where('singkatan', 'ilike', $row['singkatan_skpd'])->value('id');
        }

        // 3. Tentukan Kode (Format: KodeKategori.Urutan)
        $kode = isset($row['kode']) ? trim((string)$row['kode']) : null;

        if (empty($kode)) {
            // Generate otomatis jika kolom kode di Excel kosong
            $prefixKategori = $kategori ? $kategori->kode_kategori : '99'; // '99' jika kategori tidak ditemukan
            
            // Cari urutan terakhir di kategori ini
            $lastItem = ItemKamusUsulan::where('tenant_id', $this->tenantId)
                ->where('tahun_kamus', $this->tahun)
                ->where('id_kategori_item', $kategori?->id)
                ->whereRaw("kode ~ '^[0-9.]+$'")
                ->orderByRaw("CAST(SPLIT_PART(kode, '.', 2) AS INTEGER) DESC")
                ->first();

            $nextNum = 1;
            if ($lastItem && str_contains($lastItem->kode, '.')) {
                $nextNum = ((int) explode('.', $lastItem->kode)[1]) + 1;
            }
            $kode = $prefixKategori . '.' . str_pad($nextNum, 2, '0', STR_PAD_LEFT);
        } else {
            // Bersihkan format Excel (misal "1.0" jadi "1")
            if (is_numeric($kode)) {
                $kode = (string) (int) $kode;
            }
            // Jika user hanya input angka "1" (tanpa titik), jadikan "01"
            if (!str_contains($kode, '.') && is_numeric($kode)) {
                $kode = str_pad($kode, 2, '0', STR_PAD_LEFT);
            }
        }

        // Pastikan status_perubahan valid (BARU, BERUBAH, TETAP)
        $status = strtoupper($row['status_perubahan'] ?? 'BARU');
        if (!in_array($status, ['BARU', 'BERUBAH', 'TETAP'])) {
            $status = 'BARU';
        }

        // 4. Simpan / Update Item Kamus
        $item = ItemKamusUsulan::updateOrCreate(
            ['kode' => $kode, 'tenant_id' => $this->tenantId], // Kunci Pencarian
            [
                'tahun_kamus' => $this->tahun,
                'id_kategori_item' => $kategori ? $kategori->id : null,
                'nama_item' => $row['nama_item'],
                'definisi_operasional' => $row['definisi_operasional'] ?? null,
                'syarat_ketentuan' => $row['syarat_ketentuan'] ?? null,
                'satuan' => $row['satuan'] ?? null,
                'harga_satuan_min' => $row['harga_satuan_min'] ?? null,
                'harga_satuan_max' => $row['harga_satuan_max'] ?? null,
                'harga_satuan_teks' => $row['harga_satuan_teks'] ?? null,
                'status_perubahan' => $status,
                'aktif' => isset($row['aktif']) ? (bool)$row['aktif'] : true,
            ]
        );

        // 5. Simpan / Update Kewenangan
        if (!empty($row['kewenangan'])) {
            ItemKriteriaKewenangan::updateOrCreate(
                ['id_item' => $item->id, 'is_default' => true, 'tenant_id' => $this->tenantId],
                [
                    'prioritas' => 1,
                    'nama_kriteria' => 'Import Excel (Default)',
                    'tipe_evaluasi' => 'MANUAL',
                    'kewenangan_hasil' => strtoupper($row['kewenangan']),
                    'id_skpd_pelaksana' => $skpdId,
                    'aktif' => true,
                ]
            );
        }

        return $item;
    }
}