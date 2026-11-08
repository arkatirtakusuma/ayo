<?php

namespace App\Imports;

use App\Models\KategoriItem;
use App\Models\VisiMisi;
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
        $this->counter = KategoriItem::where('tenant_id', $tenantId)->where('tahun_kamus', $tahun)->count() + 1;
    }

    public function model(array $row): \Illuminate\Database\Eloquent\Model|array|null
    {
        if (empty($row['nama_kategori'])) return null;

        // 1. Logika Kode Kategori
        $kodeRaw = isset($row['kode_kategori']) ? (string) $row['kode_kategori'] : null;
        $kode = trim($kodeRaw);

        if (empty($kode)) {
            $lastKat = KategoriItem::where('tenant_id', $this->tenantId)
                ->where('tahun_kamus', $this->tahun)
                ->whereRaw("kode_kategori ~ '^[0-9]+$'")
                ->orderByRaw('CAST(kode_kategori AS INTEGER) DESC')
                ->first();
                
            $nextNum = $lastKat ? ((int)$lastKat->kode_kategori + 1) : $this->counter;
            $kode = str_pad($nextNum, 2, '0', STR_PAD_LEFT);
        } else {
            if (is_numeric($kode)) {
                $kode = (string) (int) $kode; 
            }
            $kode = str_pad($kode, 2, '0', STR_PAD_LEFT);
        }

        // 2. Logika Cari ID Sasaran Utama (Primer)
        $idVisiMisi = null;
        $periodeMulai = null;
        $periodeAkhir = null;

        if (!empty(trim($row['kode_sasaran_utama'] ?? ''))) {
            $kodeSasaranUtama = trim($row['kode_sasaran_utama']);
            $sasaranUtama = VisiMisi::where('tenant_id', $this->tenantId)
                ->where('tahun_mulai', '<=', $this->tahun)
                ->where('tahun_akhir', '>=', $this->tahun)
                ->where('level', 'SASARAN')
                ->where('kode', $kodeSasaranUtama)
                ->first();

            if ($sasaranUtama) {
                $idVisiMisi = $sasaranUtama->id;
                $root = $sasaranUtama->rootVisi();
                if ($root) {
                    $periodeMulai = $root->tahun_mulai;
                    $periodeAkhir = $root->tahun_akhir;
                }
            }
        }

        // 3. Status Aktif
        $aktif = isset($row['aktif']) ? (bool)$row['aktif'] : true;

        // 4. Simpan/Update Kategori
        $kategori = KategoriItem::updateOrCreate(
            [
                'tenant_id' => $this->tenantId,
                'tahun_kamus' => $this->tahun,
                'kode_kategori' => $kode, 
            ],
            [
                'nama_kategori' => $row['nama_kategori'],
                'id_visi_misi' => $idVisiMisi, // ✅ Update Sasaran Utama
                'periode_mulai' => $periodeMulai,
                'periode_akhir' => $periodeAkhir,
                'aktif' => $aktif,
                'id_sub_kegiatan' => null,
            ]
        );

        // 5. Handle Sasaran Sekunder
        if (isset($row['sasaran_sekunder']) && !empty(trim($row['sasaran_sekunder']))) {
            $kodeSasaranList = array_filter(array_map('trim', explode(',', $row['sasaran_sekunder'])));
            $sasaranIds = [];
            
            foreach ($kodeSasaranList as $kodeSek) {
                $sasaran = VisiMisi::where('tenant_id', $this->tenantId)
                    ->where('tahun_mulai', '<=', $this->tahun)
                    ->where('tahun_akhir', '>=', $this->tahun)
                    ->where('level', 'SASARAN')
                    ->where('kode', $kodeSek)
                    ->first();

                if ($sasaran) {
                    $sasaranIds[] = $sasaran->id;
                }
            }

            $kategori->sasaranSekunder()->sync($sasaranIds);
        } else {
            $kategori->sasaranSekunder()->sync([]);
        }

        return $kategori;
    }
}