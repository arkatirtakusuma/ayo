<?php

namespace App\Http\Controllers;

use App\Enums\StatusUsulan;
use App\Models\Usulan;
use Illuminate\Http\Request;

class OperatorKelurahanController extends Controller
{
    /**
     * Dashboard antrean — usulan yang perlu tindakan operator.
     */
    public function antrean(Request $request)
    {
        $user = $request->user();

        $query = Usulan::with(['warga', 'itemKamus', 'wilayah'])
            ->where('id_wilayah', $user->id_wilayah)
            ->whereIn('status', [
                StatusUsulan::USULAN_BARU->value,
                StatusUsulan::DIVERIFIKASI->value,
            ]);

        // Filter by tab status
        $tab = $request->query('tab', 'semua');
        if ($tab === 'baru') {
            $query->where('status', StatusUsulan::USULAN_BARU->value);
        } elseif ($tab === 'perlu_pencocokan') {
            $query->whereNull('id_item_kamus');
        }

        // Urutkan SLA terdekat
        $usulan = $query->orderBy('sla_deadline')->paginate(20);

        // Statistik
        $stats = [
            'baru' => Usulan::where('id_wilayah', $user->id_wilayah)
                ->where('status', StatusUsulan::USULAN_BARU->value)->count(),
            'hampir_sla' => Usulan::where('id_wilayah', $user->id_wilayah)
                ->whereNotNull('sla_deadline')
                ->whereBetween('sla_deadline', [now(), now()->addDays(2)])
                ->whereNotIn('status', ['SELESAI', 'DIARSIPKAN', 'LEWAT_SLA'])->count(),
            'lewat_sla' => Usulan::where('id_wilayah', $user->id_wilayah)
                ->where('status', StatusUsulan::LEWAT_SLA->value)->count(),
            'selesai_bulan_ini' => Usulan::where('id_wilayah', $user->id_wilayah)
                ->where('status', StatusUsulan::SELESAI->value)
                ->whereMonth('updated_at', now()->month)
                ->whereYear('updated_at', now()->year)
                ->count(),
        ];

        return view('operator.kelurahan.antrean', compact('usulan', 'stats', 'tab'));
    }

    /**
     * Semua usulan (histori lengkap).
     */
    public function semua(Request $request)
    {
        $user = $request->user();

        $usulan = Usulan::with(['warga', 'itemKamus', 'wilayah'])
            ->where('id_wilayah', $user->id_wilayah)
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('operator.kelurahan.semua', compact('usulan'));
    }

    /**
     * Placeholder Konsep Kelurahan (Form 1).
     */
    public function konsep()
    {
        return view('operator.kelurahan.konsep');
    }

    /**
     * Detail usulan.
     */
    public function detail(Request $request, int $id)
    {
        $user = $request->user();

        $usulan = Usulan::with([
            'warga', 'itemKamus.kategori', 'wilayah.induk',
            'rekomendasiAi.itemKamus.kategori',
            'keputusanKewenangan.kriteria',
            'riwayatStatus',
            'penerusanSkpd.skpd',
            'penolakan',
        ])
            ->where('id_wilayah', $user->id_wilayah)
            ->findOrFail($id);

        return view('operator.kelurahan.detail', compact('usulan'));
    }
}