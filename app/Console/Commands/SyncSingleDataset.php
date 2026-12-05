<?php

namespace App\Console\Commands;

use App\Models\SektoralDataset;
use App\Models\SektoralNilai;
use App\Models\SektoralIndikator;
use App\Models\SektoralSyncLog;
use App\Models\Wilayah;
use App\Services\SatuDataService;
use Illuminate\Console\Command;

class SyncSingleDataset extends Command
{
    protected $signature = 'ayo:sync-dataset {id : ID dataset di DB (bukan ID API)}';
    protected $description = 'Sinkronisasi satu dataset dari Satu Data Jogja (full refresh, anti-timpa MANUAL)';

    public function handle(SatuDataService $service)
    {
        $datasetId = (int) $this->argument('id');

        $sampleKecamatan = Wilayah::withoutGlobalScopes()->where('level', 'KECAMATAN')->first();
        if (!$sampleKecamatan) {
            $this->error('Data Wilayah belum ada.');
            return 1;
        }
        $tenantId = $sampleKecamatan->tenant_id;

        $dataset = SektoralDataset::where('tenant_id', $tenantId)->find($datasetId);
        if (!$dataset) {
            $this->error("Dataset ID {$datasetId} tidak ditemukan.");
            return 1;
        }

        if ($dataset->sumber === 'LOKAL' || !$dataset->id_api_satudata) {
            $this->error('Dataset Lokal / tanpa ID API tidak bisa di-sync.');
            return 1;
        }

        $startTime = now();
        $log = SektoralSyncLog::create([
            'tenant_id' => $tenantId,
            'action' => 'DATASET',
            'status' => 'PROCESSING',
            'pesan' => "Sync single: {$dataset->nama} (API: {$dataset->id_api_satudata})",
        ]);

        try {
            // 1. Fetch list dataset OPD (untuk dapat bidang_urusan_nama — full refresh)
            $opd = $dataset->opd;
            if ($opd && $opd->id_api_satudata) {
                $datasetsApi = $service->getDataset($opd->id_api_satudata);
                $datasetsList = $datasetsApi['data'] ?? $datasetsApi;
                $meta = collect($datasetsList)->firstWhere('id', $dataset->id_api_satudata);
                if ($meta) {
                    $dataset->update([
                        'nama' => $meta['nama'] ?? $dataset->nama,
                        'satuan' => $meta['satuan'] ?? $dataset->satuan,
                        'definisi' => $meta['definisi'] ?? $dataset->definisi,
                        'bidang_urusan_nama' => $meta['bidang_urusan_nama'] ?? $dataset->bidang_urusan_nama,
                    ]);
                }
            }

            // 2. Fetch detail
            $detailApi = $service->getDatasetDetail($dataset->id_api_satudata);
            if (empty($detailApi)) {
                throw new \RuntimeException('Respons detail API kosong.');
            }
            $detail = $detailApi['data'] ?? $detailApi;

            // 3. Update metadata dari detail (jika root detail punya)
            $upd = [];
            if (!empty($detail['nama']))     $upd['nama']     = $detail['nama'];
            if (!empty($detail['satuan']))   $upd['satuan']   = $detail['satuan'];
            if (!empty($detail['definisi'])) $upd['definisi'] = $detail['definisi'];
            if ($upd) $dataset->update($upd);

            $totalNilai = 0;
            $totalNilaiDilewati = 0;
            $totalIndikator = 0;
            $totalIndikatorDilewati = 0;

            // 4. NILAI TAHUNAN — anti-timpa MANUAL (dengan dukungan kategori)
            $yearValues = $detail['year_values'] ?? $detail['nilai'] ?? [];
            foreach ($yearValues as $yv) {
                $tahunNilai = $yv['tahun'] ?? $yv['year'] ?? null;
                if (!$tahunNilai) continue;
                
                $nilaiBaru = $yv['nilai_numerik'] ?? $yv['value'] ?? 0;
                // Tangkap kategori dari API jika ada (mendukung berbagai nama field)
                $kategori = $yv['kategori'] ?? $yv['label'] ?? $yv['nama_kategori'] ?? null;

                $adaManual = SektoralNilai::where('sektoral_dataset_id', $dataset->id)
                    ->where('tahun', $tahunNilai)
                    ->where('kategori', $kategori)
                    ->whereNull('id_wilayah')
                    ->where('sumber_data', 'MANUAL')
                    ->exists();

                $apiRow = SektoralNilai::where('sektoral_dataset_id', $dataset->id)
                    ->where('tahun', $tahunNilai)
                    ->where('kategori', $kategori)
                    ->whereNull('id_wilayah')
                    ->where('sumber_data', 'API')
                    ->first();

                if ($adaManual) {
                    if ($apiRow) {
                        $apiRow->update(['nilai' => $nilaiBaru]);
                    } else {
                        SektoralNilai::create([
                            'sektoral_dataset_id' => $dataset->id,
                            'tahun' => $tahunNilai,
                            'kategori' => $kategori,
                            'nilai' => $nilaiBaru,
                            'id_wilayah' => null,
                            'sumber_data' => 'API',
                            'di_override_at' => now(),
                        ]);
                    }
                    $totalNilaiDilewati++;
                } else {
                    if ($apiRow) {
                        $apiRow->update(['nilai' => $nilaiBaru, 'di_override_at' => null]);
                    } else {
                        SektoralNilai::create([
                            'sektoral_dataset_id' => $dataset->id,
                            'tahun' => $tahunNilai,
                            'kategori' => $kategori,
                            'nilai' => $nilaiBaru,
                            'id_wilayah' => null,
                            'sumber_data' => 'API',
                        ]);
                    }
                    $totalNilai++;
                }
            }

            // 5. INDIKATOR KECAMATAN — anti-timpa MANUAL
            $indikators = $detail['indikator'] ?? [];
            foreach ($indikators as $ind) {
                $namaWilayah = $service->normaliseName($ind['wilayah'] ?? $ind['nama_wilayah'] ?? '');
                if (empty($namaWilayah)) continue;

                $wilayah = Wilayah::withoutGlobalScopes()
                    ->where('tenant_id', $tenantId)
                    ->where('level', 'KECAMATAN')
                    ->where('nama', 'ilike', $namaWilayah)
                    ->first();

                if (!$wilayah) continue;

                $tahunIndikator = $detail['tahun'] ?? date('Y');
                $nilaiBaru = $ind['nilai'] ?? $ind['value'] ?? 0;

                $adaManual = SektoralIndikator::where('sektoral_dataset_id', $dataset->id)
                    ->where('id_wilayah', $wilayah->id)
                    ->where('tahun', $tahunIndikator)
                    ->where('sumber_data', 'MANUAL')
                    ->exists();

                $apiRow = SektoralIndikator::where('sektoral_dataset_id', $dataset->id)
                    ->where('id_wilayah', $wilayah->id)
                    ->where('tahun', $tahunIndikator)
                    ->where('sumber_data', 'API')
                    ->first();

                if ($adaManual) {
                    if ($apiRow) {
                        $apiRow->update(['nilai' => $nilaiBaru]);
                    } else {
                        SektoralIndikator::create([
                            'sektoral_dataset_id' => $dataset->id,
                            'nama' => $dataset->nama,
                            'id_wilayah' => $wilayah->id,
                            'tahun' => $tahunIndikator,
                            'nilai' => $nilaiBaru,
                            'sumber_data' => 'API',
                            'di_override_at' => now(),
                        ]);
                    }
                    $totalIndikatorDilewati++;
                } else {
                    if ($apiRow) {
                        $apiRow->update(['nilai' => $nilaiBaru, 'di_override_at' => null]);
                    } else {
                        SektoralIndikator::create([
                            'sektoral_dataset_id' => $dataset->id,
                            'nama' => $dataset->nama,
                            'id_wilayah' => $wilayah->id,
                            'tahun' => $tahunIndikator,
                            'nilai' => $nilaiBaru,
                            'sumber_data' => 'API',
                        ]);
                    }
                    $totalIndikator++;
                }
            }

            $ringkasan = "Dataset '{$dataset->nama}'. "
                . "Nilai ditulis: {$totalNilai}, manual dilewati: {$totalNilaiDilewati}, "
                . "Indikator ditulis: {$totalIndikator}, manual dilewati: {$totalIndikatorDilewati}";

            $log->update([
                'status' => 'SUCCESS',
                'pesan' => $ringkasan,
                'selesai_pada' => now(),
                'durasi_ms' => (int) $startTime->diffInMilliseconds(now()),
            ]);

            $this->info("Selesai! {$ringkasan}");
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'FAILED',
                'pesan' => $e->getMessage(),
                'selesai_pada' => now(),
                'durasi_ms' => (int) $startTime->diffInMilliseconds(now()),
            ]);
            $this->error('Gagal: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }
}