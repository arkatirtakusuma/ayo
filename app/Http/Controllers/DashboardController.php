<?php

namespace App\Http\Controllers;

class DashboardController extends Controller
{
    public function warga()
    {
        $user = auth()->user();
        $idKelurahan = $user->id_wilayah;
        $idKecamatan = \App\Models\Wilayah::find($idKelurahan)?->id_induk;

        // 1. Usulan Milik Warga
        $usulans = \App\Models\Usulan::where('id_warga', $user->id)
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        // 2. Statistik Usulan & Anggaran (Form 2)
        $totalAnggaranKelurahan = \App\Models\Usulan::where('id_wilayah', $idKelurahan)
            ->sum(\Illuminate\Support\Facades\DB::raw('COALESCE(pembiayaan_kelurahan, 0) + COALESCE(pembiayaan_pd, 0) + COALESCE(pembiayaan_lain, 0)'));

        $totalAnggaranKecamatan = \App\Models\Usulan::whereHas('wilayah', function($q) use ($idKecamatan) {
            $q->where('id_induk', $idKecamatan);
        })->sum(\Illuminate\Support\Facades\DB::raw('COALESCE(pembiayaan_kelurahan, 0) + COALESCE(pembiayaan_pd, 0) + COALESCE(pembiayaan_lain, 0)'));

        $stats = [
            'usulan_warga' => \App\Models\Usulan::where('id_warga', $user->id)->count(),
            'usulan_kelurahan' => \App\Models\Usulan::where('id_wilayah', $idKelurahan)->count(),
            'usulan_kecamatan' => \App\Models\Usulan::whereHas('wilayah', function($q) use ($idKecamatan) {
                $q->where('id_induk', $idKecamatan);
            })->count(),
            'anggaran_kelurahan' => $totalAnggaranKelurahan,
            'anggaran_kecamatan' => $totalAnggaranKecamatan,
        ];

        return view('warga.beranda', compact('user', 'usulans', 'stats'));
    }
}