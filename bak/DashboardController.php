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
        
        // 1. Statistik Warga (Personal)
        $querySaya = \App\Models\Usulan::where('id_warga', $user->id)->where('tahun_siklus', $tahunAktif);
        $stats = [
            'total' => $querySaya->count(),
            'anggaran' => (clone $querySaya)->sum(\DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)')),
        ];

        // 2. Statistik Kelurahan
        $queryKelurahan = \App\Models\Usulan::where('id_wilayah', $user->id_wilayah)->where('tahun_siklus', $tahunAktif);
        $statsKelurahan = [
            'total' => $queryKelurahan->count(),
            'anggaran' => (clone $queryKelurahan)->sum(\DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)')),
        ];

        // 3. Statistik Kecamatan
        // Cari ID Kecamatan induk dari Kelurahan user
        $idKecamatan = \App\Models\Wilayah::where('id', $user->id_wilayah)->value('id_induk');
        $kelurahanIds = \App\Models\Wilayah::where('id_induk', $idKecamatan)->pluck('id');
        
        $queryKecamatan = \App\Models\Usulan::whereIn('id_wilayah', $kelurahanIds)->where('tahun_siklus', $tahunAktif);
        $statsKecamatan = [
            'total' => $queryKecamatan->count(),
            'anggaran' => (clone $queryKecamatan)->sum(\DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)')),
        ];

        // 4. Riwayat Usulan Warga
        $usulanList = \App\Models\Usulan::where('id_warga', $user->id)
            ->orderByDesc('created_at')
            ->take(5) // Ambil 5 terbaru
            ->get();

        return view('warga.beranda', compact('stats', 'statsKelurahan', 'statsKecamatan', 'usulanList'));
    }
}