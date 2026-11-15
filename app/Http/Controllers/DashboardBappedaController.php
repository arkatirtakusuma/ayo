<?php

namespace App\Http\Controllers;

use App\Enums\StatusKonsep;
use App\Enums\StatusUsulan;
use App\Models\KonsepKelurahan;
use App\Models\User;
use App\Models\Usulan;
use App\Models\Wilayah;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class DashboardBappedaController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();

        // 1. Ringkasan Global
        $totalUsulan = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->count();
        $totalAnggaran = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)
            ->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)'));

        // 2. Pergerakan Status (untuk Bar Chart)
        $statusCounts = Usulan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        // 2b. Total Anggaran per Status (untuk Tooltip Chart)
        $anggaranByStatus = Usulan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif)
            ->select('status', DB::raw('SUM(COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)) as total'))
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

        // 4. Pagination untuk tabel kecamatan
        $perKecamatan = $this->paginateCollection($perKecamatan, $request, 15);

        return view('operator.bappeda.dashboard', compact(
            'totalUsulan', 'totalAnggaran', 'statusCounts', 'anggaranByStatus', 'perKecamatan', 'tahunAktif'
        ));
    }

    public function detailKecamatan(Request $request, $id)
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

        // Card KPI untuk kecamatan
        $totalUsulan = (int) $perKelurahan->sum('total_usulan');
        $totalAnggaran = (float) $perKelurahan->sum('total_anggaran');

        // Pagination tabel kelurahan
        $perKelurahan = $this->paginateCollection($perKelurahan, $request, 15);

        return view('operator.bappeda.dashboard-kecamatan', compact(
            'kecamatan', 'perKelurahan', 'tahunAktif', 'totalUsulan', 'totalAnggaran'
        ));
    }

    public function detailKelurahan($id)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();

        $kelurahan = Wilayah::where('tenant_id', $tenantId)->findOrFail($id);
        $kecamatan = Wilayah::find($kelurahan->id_induk);

        // Ambil konsep kelurahan tahun aktif (untuk guard tombol print Form 1)
        $konsep = KonsepKelurahan::where('id_wilayah', $kelurahan->id)
            ->where('tahun_siklus', $tahunAktif)
            ->first();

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
            if ($a->total_usulan !== $b->total_usulan) {
                return $b->total_usulan <=> $a->total_usulan;
            }
            return $b->total_anggaran <=> $a->total_anggaran;
        })->values();

        $totalUsulan = $usulans->count();
        $totalAnggaran = $perKategori->sum('total_anggaran');

        return view('operator.bappeda.dashboard-kelurahan', compact(
            'kelurahan', 'kecamatan', 'perKategori', 'tahunAktif', 'totalUsulan', 'totalAnggaran', 'konsep'
        ));
    }

    // =========================================================
    // CETAK PDF (Bappeda versi — untuk semua kelurahan/kecamatan)
    // =========================================================

    public function cetakForm1(Request $request, int $kelurahanId)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();
        $tahun = (int) $request->query('tahun', $tahunAktif);

        $kelurahan = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KELURAHAN')
            ->findOrFail($kelurahanId);

        $konsep = KonsepKelurahan::with(['kampung', 'wilayah'])
            ->where('id_wilayah', $kelurahan->id)
            ->where('tahun_siklus', $tahun)
            ->first();

        if (! $konsep) {
            abort(404, "Konsep tahun {$tahun} tidak ditemukan untuk kelurahan ini.");
        }

        $isPastYear = $tahun < $tahunAktif;
        $isFinal = $konsep->status === StatusKonsep::DIVERIFIKASI_BAPPEDA;

        if (! $isPastYear && ! $isFinal) {
            abort(403, 'Form 1 hanya bisa dicetak setelah Konsep disetujui final oleh Bappeda, atau untuk tahun yang sudah lewat.');
        }

        $user = $this->buildMockUser($kelurahan, 'Operator ' . $kelurahan->nama);

        $pdf = Pdf::loadView('operator.kelurahan.pdf.form1', compact('user', 'konsep'))
            ->setPaper('a4', 'landscape');

        return $pdf->stream('Form-1-' . $tahun . '-' . str_replace(' ', '-', $kelurahan->nama) . '.pdf');
    }

    public function cetakForm2(Request $request, int $kelurahanId)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();
        $tahun = (int) $request->query('tahun', $tahunAktif);

        $kelurahan = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KELURAHAN')
            ->findOrFail($kelurahanId);

        $statusValid = [
            StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
            StatusUsulan::KEWENANGAN_KELURAHAN->value,
            StatusUsulan::KEWENANGAN_KECAMATAN->value,
            StatusUsulan::DITERUSKAN_KE_SKPD->value,
            StatusUsulan::DITINDAKLANJUTI->value,
            StatusUsulan::DITANGGAPI_BELUM_TINDAK->value,
        ];

        $allUsulans = Usulan::with(['itemKamus.kategori', 'penerusanSkpd.skpd', 'keputusanKewenangan'])
            ->where('tenant_id', $tenantId)
            ->where('id_wilayah', $kelurahan->id)
            ->where('tahun_siklus', $tahun)
            ->whereIn('status', $statusValid)
            ->orderBy('id_item_kamus')
            ->orderBy('created_at')
            ->get();

        $usulanWilayah = $allUsulans->filter(fn($u) => ($u->pembiayaan_kelurahan ?? 0) > 0);
        $usulanPd      = $allUsulans->filter(fn($u) => ($u->pembiayaan_pd ?? 0) > 0 || ($u->pembiayaan_lain ?? 0) > 0);

        $user = $this->buildMockUser($kelurahan, 'Operator ' . $kelurahan->nama);

        $pdf = Pdf::loadView('operator.kelurahan.pdf.form2', compact('usulanWilayah', 'usulanPd', 'user'))
            ->setPaper('a4', 'landscape');

        return $pdf->stream('Form-2-' . $tahun . '-' . str_replace(' ', '-', $kelurahan->nama) . '.pdf');
    }

    public function cetakForm22(Request $request, int $kelurahanId)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();
        $tahun = (int) $request->query('tahun', $tahunAktif);

        $kelurahan = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KELURAHAN')
            ->findOrFail($kelurahanId);

        $usulanLuarPagu = Usulan::with(['itemKamus', 'penerusanSkpd.skpd'])
            ->where('tenant_id', $tenantId)
            ->where('id_wilayah', $kelurahan->id)
            ->where('tahun_siklus', $tahun)
            ->where('is_luar_pagu', true)
            ->get();

        $usulanLuarKamus = Usulan::with(['penerusanSkpd.skpd'])
            ->where('tenant_id', $tenantId)
            ->where('id_wilayah', $kelurahan->id)
            ->where('tahun_siklus', $tahun)
            ->whereNull('id_item_kamus')
            ->where('is_luar_pagu', false)
            ->get();

        $user = $this->buildMockUser($kelurahan, 'Operator ' . $kelurahan->nama);

        $pdf = Pdf::loadView('operator.kelurahan.pdf.form2-2', compact('usulanLuarPagu', 'usulanLuarKamus', 'user'))
            ->setPaper('a4', 'landscape');

        return $pdf->stream('Form-2.2-' . $tahun . '-' . str_replace(' ', '-', $kelurahan->nama) . '.pdf');
    }

    public function cetakForm3(Request $request, int $kecamatanId)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();
        $tahun = (int) $request->query('tahun', $tahunAktif);

        $kecamatan = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KECAMATAN')
            ->findOrFail($kecamatanId);

        $kelurahans = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KELURAHAN')
            ->where('id_induk', $kecamatan->id)
            ->where('aktif', true)
            ->orderBy('nama')
            ->get();

        $statusValid = [
            StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
            StatusUsulan::DITERUSKAN_KE_SKPD->value,
            StatusUsulan::KEWENANGAN_KECAMATAN->value,
        ];

        $dataKelurahan = [];
        foreach ($kelurahans as $kel) {
            $konsep = KonsepKelurahan::where('id_wilayah', $kel->id)
                ->where('tahun_siklus', $tahun)
                ->first();

            $usulans = Usulan::with(['itemKamus', 'penerusanSkpd.skpd'])
                ->where('tenant_id', $tenantId)
                ->where('id_wilayah', $kel->id)
                ->where('tahun_siklus', $tahun)
                ->whereIn('status', $statusValid)
                ->orderBy('id_item_kamus')
                ->get();

            $dataKelurahan[] = [
                'kelurahan' => $kel,
                'konsep'    => $konsep,
                'usulans'   => $usulans,
            ];
        }

        // Usulan inisiatif kecamatan (id_wilayah = kecamatan)
        $usulansKecamatan = Usulan::with(['itemKamus', 'penerusanSkpd.skpd'])
            ->where('tenant_id', $tenantId)
            ->where('id_wilayah', $kecamatan->id)
            ->where('tahun_siklus', $tahun)
            ->whereIn('status', $statusValid)
            ->orderBy('id_item_kamus')
            ->get();

        $user = $this->buildMockUser($kecamatan, 'Operator ' . $kecamatan->nama);

        $pdf = Pdf::loadView('operator.kecamatan.pdf.form3', compact('user', 'dataKelurahan', 'usulansKecamatan', 'tahun'))
            ->setPaper('a4', 'landscape');

        return $pdf->stream('Form-3-' . $tahun . '-' . str_replace(' ', '-', $kecamatan->nama) . '.pdf');
    }

    // =========================================================
    // HELPER
    // =========================================================

    private function paginateCollection($collection, Request $request, int $perPage = 15): LengthAwarePaginator
    {
        $page = (int) $request->input('page', 1);
        return new LengthAwarePaginator(
            $collection->forPage($page, $perPage)->values(),
            $collection->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );
    }

    /**
     * Bangun objek user tiruan untuk view PDF (view asli memakai $user->wilayah).
     */
    private function buildMockUser(Wilayah $wilayah, string $name): User
    {
        $user = new User();
        $user->name = $name;
        $user->id_wilayah = $wilayah->id;
        $user->setRelation('wilayah', $wilayah);
        return $user;
    }
}