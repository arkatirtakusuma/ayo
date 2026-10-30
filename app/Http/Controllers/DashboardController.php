<?php

namespace App\Http\Controllers;

class DashboardController extends Controller
{
    public function warga()
    {
        $user = auth()->user();
        
        // Ambil usulan milik warga ini berdasarkan id_warga
        $usulans = \App\Models\Usulan::where('id_warga', $user->id)
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        // Hitung statistik
        $stats = [
            'total' => \App\Models\Usulan::where('id_warga', $user->id)->count(),
            'selesai' => \App\Models\Usulan::where('id_warga', $user->id)->where('status', 'SELESAI')->count(),
            'proses' => \App\Models\Usulan::where('id_warga', $user->id)->whereNotIn('status', ['SELESAI', 'DITOLAK', 'DITOLAK_SKPD'])->count(),
        ];

        return view('warga.beranda', compact('user', 'usulans', 'stats'));
    }

    public function operator()
    {
        return view('operator.beranda');
    }
}