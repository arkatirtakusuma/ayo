<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class KlasifikasiRingkasanService
{
    /**
     * Menghitung kewenangan substantif berdasarkan
     * keputusan kewenangan terakhir setiap usulan.
     *
     * Rekap administratif Kota tidak otomatis menjadi
     * kewenangan Kota.
     */
    public function ringkasanKewenangan($tenantId, $tahunSiklus): array
    {
        $rumusEstimasi = "
            CASE
                WHEN u.sumber_usulan = 'WARGA'
                    AND COALESCE(u.estimasi_harga_warga, 0) > 0
                    THEN u.estimasi_harga_warga
                WHEN u.sumber_usulan IN ('KELURAHAN', 'KECAMATAN')
                    AND COALESCE(u.estimasi_harga_operator, 0) > 0
                    THEN u.estimasi_harga_operator
                ELSE (
                    COALESCE(u.volume_nilai, 0) *
                    (
                        COALESCE(u.harga_satuan_min_snapshot, 0) +
                        COALESCE(u.harga_satuan_max_snapshot, 0)
                    ) / 2
                )
            END
        ";

        $rumusPembiayaan = "
            COALESCE(u.pembiayaan_kelurahan, 0) +
            COALESCE(u.pembiayaan_pd, 0) +
            COALESCE(u.pembiayaan_lain, 0)
        ";

        $keputusanTerakhir = DB::table('usulan_keputusan_kewenangan')
            ->selectRaw("
                DISTINCT ON (id_usulan)
                id_usulan,
                kewenangan,
                diputuskan_pada,
                id
            ")
            ->where('tenant_id', $tenantId)
            ->orderBy('id_usulan')
            ->orderByRaw('diputuskan_pada DESC NULLS LAST')
            ->orderByDesc('id');

        $rumusKelompok = "
            CASE
                WHEN u.status = 'MASUK_REKAP_KOTA'
                    THEN 'KOTA'

                WHEN u.status = 'DITUNDA_SIKLUS_BERIKUT'
                    THEN 'DITUNDA'

                WHEN keputusan_terakhir.kewenangan IN (
                    'KELURAHAN',
                    'KECAMATAN',
                    'SKPD',
                    'KOTA'
                )
                    THEN keputusan_terakhir.kewenangan

                ELSE 'BELUM'
            END
        ";

        $hasil = DB::table('usulan as u')
            ->leftJoinSub(
                $keputusanTerakhir,
                'keputusan_terakhir',
                function ($join) {
                    $join->on(
                        'keputusan_terakhir.id_usulan',
                        '=',
                        'u.id'
                    );
                }
            )
            ->where('u.tenant_id', $tenantId)
            ->where('u.tahun_siklus', $tahunSiklus)
            ->selectRaw("
                {$rumusKelompok} AS kelompok,
                COUNT(*) AS jumlah,
                COALESCE(SUM({$rumusEstimasi}), 0) AS estimasi,
                COALESCE(SUM({$rumusPembiayaan}), 0) AS pembiayaan
            ")
            ->groupByRaw($rumusKelompok)
            ->get()
            ->keyBy('kelompok');

        $kelompokResmi = [
            'KELURAHAN',
            'KECAMATAN',
            'SKPD',
            'KOTA',
            'DITUNDA',
            'BELUM',
        ];

        $ringkasan = [];

        foreach ($kelompokResmi as $kelompok) {
            $baris = $hasil->get($kelompok);

            $ringkasan[$kelompok] = [
                'jumlah' => (int) ($baris->jumlah ?? 0),
                'estimasi' => (float) ($baris->estimasi ?? 0),
                'pembiayaan' => (float) ($baris->pembiayaan ?? 0),
            ];
        }

        return $ringkasan;
    }

    /**
     * Audit distribusi status proses aktual.
     * Tidak digunakan untuk menentukan kewenangan substantif.
     */
    public function ringkasanStatusProses($tenantId, $tahunSiklus): array
    {
        $rumusEstimasi = "
            CASE
                WHEN sumber_usulan = 'WARGA'
                    AND COALESCE(estimasi_harga_warga, 0) > 0
                    THEN estimasi_harga_warga
                WHEN sumber_usulan IN ('KELURAHAN', 'KECAMATAN')
                    AND COALESCE(estimasi_harga_operator, 0) > 0
                    THEN estimasi_harga_operator
                ELSE (
                    COALESCE(volume_nilai, 0) *
                    (
                        COALESCE(harga_satuan_min_snapshot, 0) +
                        COALESCE(harga_satuan_max_snapshot, 0)
                    ) / 2
                )
            END
        ";

        $rumusPembiayaan = "
            COALESCE(pembiayaan_kelurahan, 0) +
            COALESCE(pembiayaan_pd, 0) +
            COALESCE(pembiayaan_lain, 0)
        ";

        return DB::table('usulan')
            ->where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunSiklus)
            ->select('status')
            ->selectRaw("
                COUNT(*) AS total,
                SUM({$rumusEstimasi}) AS total_estimasi,
                SUM({$rumusPembiayaan}) AS total_pembiayaan
            ")
            ->groupBy('status')
            ->orderByDesc('total')
            ->get()
            ->map(function ($item) {
                $status = $item->status;

                $enumStatus = is_string($status)
                    ? \App\Enums\StatusUsulan::tryFrom($status)
                    : null;

                return [
                    'kode' => $status ?? 'NULL',
                    'nama' => $enumStatus
                        ? $enumStatus->label()
                        : ($status === null
                            ? 'Status kosong (NULL)'
                            : 'Status tidak dikenali'),
                    'total' => (int) $item->total,
                    'estimasi' => (float) $item->total_estimasi,
                    'pembiayaan' => (float) $item->total_pembiayaan,
                ];
            })
            ->values()
            ->toArray();
    }


    /**
     * Rincian audit estimasi dan pembiayaan untuk setiap usulan.
     * Diurutkan berdasarkan selisih absolut terbesar.
     */
    public function rincianSelisihPembiayaan($tenantId, $tahunSiklus)
    {
        $rumusEstimasi = "
            CASE
                WHEN u.sumber_usulan = 'WARGA'
                    AND COALESCE(u.estimasi_harga_warga, 0) > 0
                    THEN u.estimasi_harga_warga

                WHEN u.sumber_usulan IN ('KELURAHAN', 'KECAMATAN')
                    AND COALESCE(u.estimasi_harga_operator, 0) > 0
                    THEN u.estimasi_harga_operator

                ELSE (
                    COALESCE(u.volume_nilai, 0) *
                    (
                        COALESCE(u.harga_satuan_min_snapshot, 0) +
                        COALESCE(u.harga_satuan_max_snapshot, 0)
                    ) / 2
                )
            END
        ";

        $rumusPembiayaan = "
            COALESCE(u.pembiayaan_kelurahan, 0) +
            COALESCE(u.pembiayaan_pd, 0) +
            COALESCE(u.pembiayaan_lain, 0)
        ";

        $keputusanTerakhir = DB::table('usulan_keputusan_kewenangan')
            ->selectRaw("
                DISTINCT ON (id_usulan)
                id_usulan,
                kewenangan
            ")
            ->where('tenant_id', $tenantId)
            ->orderBy('id_usulan')
            ->orderByRaw('diputuskan_pada DESC NULLS LAST')
            ->orderByDesc('id');

        return DB::table('usulan as u')
            ->leftJoinSub(
                $keputusanTerakhir,
                'keputusan_terakhir',
                function ($join) {
                    $join->on(
                        'keputusan_terakhir.id_usulan',
                        '=',
                        'u.id'
                    );
                }
            )
            ->where('u.tenant_id', $tenantId)
            ->where('u.tahun_siklus', $tahunSiklus)
            ->selectRaw("
                u.id,
                u.kode_ayo,
                COALESCE(
                    u.nama_item_snapshot,
                    u.nama_item_manual,
                    u.permasalahan,
                    'Usulan tanpa nama'
                ) AS nama_usulan,

                COALESCE(
                    keputusan_terakhir.kewenangan,
                    'BELUM'
                ) AS kewenangan,

                ({$rumusEstimasi}) AS estimasi,

                COALESCE(u.pembiayaan_kelurahan, 0)
                    AS pembiayaan_kelurahan,

                COALESCE(u.pembiayaan_pd, 0)
                    AS pembiayaan_pd,

                COALESCE(u.pembiayaan_lain, 0)
                    AS pembiayaan_lain,

                ({$rumusPembiayaan}) AS total_pembiayaan,

                (({$rumusPembiayaan}) - ({$rumusEstimasi}))
                    AS selisih,

                CASE
                    WHEN ({$rumusEstimasi}) > 0
                    THEN (
                        ({$rumusPembiayaan}) /
                        ({$rumusEstimasi})
                    ) * 100
                    ELSE NULL
                END AS persentase_pembiayaan
            ")
            ->orderByRaw(
                "ABS(({$rumusPembiayaan}) - ({$rumusEstimasi})) DESC"
            )
            ->orderBy('u.id')
            ->get();
    }
}
