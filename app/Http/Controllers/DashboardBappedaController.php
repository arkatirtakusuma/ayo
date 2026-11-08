<?php

namespace App\Http\Controllers;

use App\Models\Usulan;
use App\Models\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardBappedaController extends Controller
{
    public function index()
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();

        // 1. Ringkasan Global
        $totalUsulan = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->count();
        $totalAnggaran = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)
            ->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)'));

        // 2. Pergerakan Status
        $statusCounts = Usulan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        // 3. Usulan Per Kecamatan
        $kecamatans = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KECAMATAN')
            ->orderBy('nama')
            ->get();

        $perKecamatan = $kecamatans->map(function($kec) use ($tenantId, $tahunAktif) {
            // Ambil ID Kelurahan di bawah Kecamatan ini
            $idKelurahans = Wilayah::where('tenant_id', $tenantId)
                ->where('level', 'KELURAHAN')
                ->where('id_induk', $kec->id)
                ->pluck('id')
                ->toArray();

            // Query dasar usulan
            $usulanQuery = Usulan::where('tenant_id', $tenantId)
                ->whereIn('id_wilayah', $idKelurahans)
                ->where('tahun_siklus', $tahunAktif);

            $kec->total_usulan = (clone $usulanQuery)->count();
            $kec->total_anggaran = (clone $usulanQuery)->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)'));

            return $kec;
        });

        return view('operator.bappeda.dashboard', compact(
            'totalUsulan', 'totalAnggaran', 'statusCounts', 'perKecamatan', 'tahunAktif'
        ));
    }

    // ✅ METHOD BARU: Halaman Detail per Kecamatan
    public function detailKecamatan($id)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();

        $kecamatan = Wilayah::where('tenant_id', $tenantId)->findOrFail($id);

        // Ambil semua Kelurahan di Kecamatan ini
        $kelurahans = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KELURAHAN')
            ->where('id_induk', $kecamatan->id)
            ->orderBy('nama')
            ->get();

        // Hitung usulan & anggaran per Kelurahan
        $perKelurahan = $kelurahans->map(function($kel) use ($tenantId, $tahunAktif) {
            $usulanQuery = Usulan::where('tenant_id', $tenantId)
                ->where('id_wilayah', $kel->id)
                ->where('tahun_siklus', $tahunAktif);

            $kel->total_usulan = (clone $usulanQuery)->count();
            $kel->total_anggaran = (clone $usulanQuery)->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)'));
            return $kel;
        });

        return view('operator.bappeda.dashboard-kecamatan', compact('kecamatan', 'perKelurahan', 'tahunAktif'));
    }
}