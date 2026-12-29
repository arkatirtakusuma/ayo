<?php

namespace App\Http\Controllers;

use App\Models\Usulan;
use App\Models\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Dashboard untuk Warga
     */
    public function warga()
    {
        $user = auth()->user();
        $tahunAktif = tahun_siklus_aktif();

        // Estimasi berdasarkan sumber usulan.
        $rumusEstimasi = "CASE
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
        END";
        
        // Rumus Final Operator
        $rumusFinal = "(COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0))";

        // Rumus Total Efektif per baris: Jika Final > 0 pakai Final, jika 0 pakai Estimasi
        $rumusTotalEfektif = "CASE 
            WHEN {$rumusFinal} > 0 THEN {$rumusFinal}
            ELSE {$rumusEstimasi}
        END";

        // 1. Statistik Warga (Personal)
        $querySaya = \App\Models\Usulan::where('id_warga', $user->id)->where('tahun_siklus', $tahunAktif);
        $stats = [
            'total' => (clone $querySaya)->count(),
            'anggaran' => (clone $querySaya)->sum(\DB::raw($rumusTotalEfektif)),
            'final' => (clone $querySaya)->sum(\DB::raw($rumusFinal)),
            'estimasi' => (clone $querySaya)->sum(\DB::raw($rumusEstimasi)),
        ];

        // 2. Statistik Kelurahan
        $queryKelurahan = \App\Models\Usulan::where('id_wilayah', $user->id_wilayah)->where('tahun_siklus', $tahunAktif);
        $statsKelurahan = [
            'total' => (clone $queryKelurahan)->count(),
            'anggaran' => (clone $queryKelurahan)->sum(\DB::raw($rumusTotalEfektif)),
            'final' => (clone $queryKelurahan)->sum(\DB::raw($rumusFinal)),
            'estimasi' => (clone $queryKelurahan)->sum(\DB::raw($rumusEstimasi)),
        ];

        // 3. Statistik Kecamatan
        $idKecamatan = \App\Models\Wilayah::where('id', $user->id_wilayah)->value('id_induk');
        $kelurahanIds = \App\Models\Wilayah::where('id_induk', $idKecamatan)->pluck('id');
        
        $queryKecamatan = \App\Models\Usulan::whereIn('id_wilayah', $kelurahanIds)->where('tahun_siklus', $tahunAktif);
        $statsKecamatan = [
            'total' => (clone $queryKecamatan)->count(),
            'anggaran' => (clone $queryKecamatan)->sum(\DB::raw($rumusTotalEfektif)),
            'final' => (clone $queryKecamatan)->sum(\DB::raw($rumusFinal)),
            'estimasi' => (clone $queryKecamatan)->sum(\DB::raw($rumusEstimasi)),
        ];

        // 4. Riwayat Usulan Warga
        $usulanList = \App\Models\Usulan::where('id_warga', $user->id)
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        return view('warga.beranda', compact('stats', 'statsKelurahan', 'statsKecamatan', 'usulanList'));
    }

    public function konsep()
    {
        $user = auth()->user();
        $tahunAktif = tahun_siklus_aktif();

        // Ambil Konsep Kelurahan yang sudah disepakati/diverifikasi
        $konsepKelurahan = \App\Models\KonsepKelurahan::where('id_wilayah', $user->id_wilayah)
            ->where('tahun_siklus', $tahunAktif)
            ->whereIn('status', [
                \App\Enums\StatusKonsep::DISEPAKATI_FORUM,
                \App\Enums\StatusKonsep::DIVERIFIKASI_KECAMATAN,
                \App\Enums\StatusKonsep::DIVERIFIKASI_BAPPEDA,
            ])
            ->with(['kampung', 'wilayah'])
            ->first();

        return view('warga.konsep', compact('konsepKelurahan', 'tahunAktif'));
    }
}