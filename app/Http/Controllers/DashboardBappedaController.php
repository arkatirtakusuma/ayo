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
            $idKelurahans = Wilayah::where('tenant_id', $tenantId)
                ->where('level', 'KELURAHAN')
                ->where('id_induk', $kec->id)
                ->pluck('id')
                ->toArray();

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

    public function detailKecamatan($id)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();

        $kecamatan = Wilayah::where('tenant_id', $tenantId)->findOrFail($id);

        $kelurahans = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KELURAHAN')
            ->where('id_induk', $kecamatan->id)
            ->orderBy('nama')
            ->get();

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

    // ✅ METHOD BARU: Halaman Detail per Kelurahan (Berisi Kategori Usulan)
    public function detailKelurahan($id)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();

        $kelurahan = Wilayah::where('tenant_id', $tenantId)->findOrFail($id);
        $kecamatan = Wilayah::find($kelurahan->id_induk);

        // Ambil semua usulan di kelurahan ini, kelompokkan berdasarkan kategori
        $usulans = Usulan::with('kategoriItem')
            ->where('tenant_id', $tenantId)
            ->where('id_wilayah', $kelurahan->id)
            ->where('tahun_siklus', $tahunAktif)
            ->get();

            $perKategori = $usulans->groupBy(function($item) {
                return $item->kategoriItem ? $item->kategoriItem->nama_kategori : 'Tanpa Kategori / Luar Kamus';
            })->map(function($group, $namaKategori) {
                return (object) [
                    'nama_kategori' => $namaKategori,
                    'total_usulan' => $group->count(),
                    'total_anggaran' => $group->sum(function($u) {
                        return ($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0);
                    })
                ];
            })->sort(function($a, $b) {
                // 1. Prioritas utama: Jumlah Usulan (Descending)
                if ($a->total_usulan !== $b->total_usulan) {
                    return $b->total_usulan <=> $a->total_usulan;
                }
                // 2. Jika jumlah usulan sama, urutkan berdasarkan Total Anggaran (Descending)
                return $b->total_anggaran <=> $a->total_anggaran;
            })->values();

        $totalUsulan = $usulans->count();
        $totalAnggaran = $perKategori->sum('total_anggaran');

        return view('operator.bappeda.dashboard-kelurahan', compact('kelurahan', 'kecamatan', 'perKategori', 'tahunAktif', 'totalUsulan', 'totalAnggaran'));
    }
}