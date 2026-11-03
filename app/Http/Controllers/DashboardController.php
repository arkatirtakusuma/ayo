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

        // 1. Data Personal Warga
        $queryWarga = Usulan::where('id_warga', $user->id);
        $stats['warga_count'] = $queryWarga->count();
        $stats['warga_anggaran'] = $queryWarga->sum(DB::raw('COALESCE(pembiayaan_kelurahan, 0) + COALESCE(pembiayaan_pd, 0) + COALESCE(pembiayaan_lain, 0)'));

        // 2. Data Wilayah Kelurahan
        $queryKel = Usulan::where('id_wilayah', $user->id_wilayah);
        $stats['kel_count'] = $queryKel->count();
        $stats['kel_anggaran'] = $queryKel->sum(DB::raw('COALESCE(pembiayaan_kelurahan, 0) + COALESCE(pembiayaan_pd, 0) + COALESCE(pembiayaan_lain, 0)'));

        // 3. Data Wilayah Kecamatan
        $stats['kec_count'] = 0;
        $stats['kec_anggaran'] = 0;
        
        // Pastikan user punya wilayah dan wilayah tersebut punya induk (kecamatan)
        if ($user->wilayah && $user->wilayah->id_induk) {
            $idKelurahanDiKec = Wilayah::where('id_induk', $user->wilayah->id_induk)->pluck('id');
            $queryKec = Usulan::whereIn('id_wilayah', $idKelurahanDiKec);
            
            $stats['kec_count'] = $queryKec->count();
            $stats['kec_anggaran'] = $queryKec->sum(DB::raw('COALESCE(pembiayaan_kelurahan, 0) + COALESCE(pembiayaan_pd, 0) + COALESCE(pembiayaan_lain, 0)'));
        }

        // 4. Ambil 5 Usulan terakhir milik warga (untuk Riwayat)
        $usulans = Usulan::where('id_warga', $user->id)
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        return view('warga.beranda', compact('user', 'stats', 'usulans'));
    }
}