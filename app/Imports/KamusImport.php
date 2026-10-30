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
    protected $counter;

    public function __construct($tenantId, $tahun)
    {
        $this->tenantId = $tenantId;
        $this->tahun = $tahun;
        $this->counter = ItemKamusUsulan::where('tenant_id', $tenantId)->where('tahun_kamus', $tahun)->count() + 1;
    }

    public function model(array $row)
    {
        if (empty($row['nama_item'])) return null;

        // 1. Cari Kategori
        $kategori = KategoriItem::where('tenant_id', $this->tenantId)
            ->where('tahun_kamus', $this->tahun)
            ->where('nama_kategori', 'ilike', $row['nama_kategori'])
            ->first();

        // 2. Cari SKPD (jika ada)
        $skpdId = null;
        if (!empty($row['singkatan_skpd'])) {
            $skpdId = Skpd::where('tenant_id', $this->tenantId)->where('singkatan', 'ilike', $row['singkatan_skpd'])->value('id');
        }

        // 3. Tentukan Kode Ayo (Update jika ada, Generate jika baru)
        $kodeAyo = $row['kode_ayo'] ?? 'KAM-' . $this->tahun . '-' . str_pad($this->counter++, 3, '0', STR_PAD_LEFT);

        // 4. Simpan / Update Item Kamus
        $item = ItemKamusUsulan::updateOrCreate(
            ['kode_ayo' => $kodeAyo, 'tenant_id' => $this->tenantId], // Kunci Pencarian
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
                'status_perubahan' => $row['status_perubahan'] ?? 'BARU',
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