<?php

namespace App\Http\Controllers;

use App\Models\Skpd;
use Illuminate\Http\Request;
use App\Imports\SkpdImport;
use Maatwebsite\Excel\Facades\Excel;

class AdminSkpdController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = auth()->user()->tenant_id ?? 1;
        $search = $request->query('q');

        // UBAH BAGIAN INI: Urutkan berdasarkan angka pada kode SKPD (misal SKPD-001 -> 1)
        $query = Skpd::where('tenant_id', $tenantId)
            ->orderByRaw("CASE WHEN kode ~ '^SKPD-[0-9]+$' THEN CAST(SUBSTRING(kode FROM 6) AS INTEGER) ELSE 999999 END ASC");

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('nama', 'ilike', "%{$search}%")
                  ->orWhere('singkatan', 'ilike', "%{$search}%")
                  ->orWhere('kode', 'ilike', "%{$search}%"); // Tambahkan pencarian kode
            });
        }

        $skpds = $query->paginate(20)->withQueryString();

        if ($request->ajax()) {
            return view('operator.admin._table-skpd', compact('skpds'))->render();
        }

        return view('operator.admin.skpd', compact('skpds', 'search'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:150',
            'singkatan' => 'nullable|string|max:20',
        ]);

        $tenantId = auth()->user()->tenant_id ?? 1;

        // CARA BARU: Cari angka maksimal dari kode yang sudah ada di database
        $maxKode = Skpd::where('tenant_id', $tenantId)
            ->where('kode', 'like', 'SKPD-%')
            ->selectRaw('MAX(CAST(SUBSTRING(kode FROM 6) AS INTEGER)) as max_num')
            ->value('max_num');

        $nextNum = ($maxKode ?? 0) + 1;
        $kode = 'SKPD-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);

        Skpd::create([
            'tenant_id' => $tenantId,
            'kode' => $kode,
            'nama' => $request->nama,
            'singkatan' => $request->singkatan,
            'aktif' => true, 
        ]);

        return back()->with('sukses', 'SKPD berhasil ditambahkan dengan Kode: ' . $kode);
    }

    public function edit($id)
    {
        $skpd = Skpd::findOrFail($id);
        return view('operator.admin.skpd-edit', compact('skpd'));
    }

    public function update(Request $request, $id)
    {
        $skpd = Skpd::findOrFail($id);
        
        $request->validate([
            'nama' => 'required|string|max:150',
            'singkatan' => 'nullable|string|max:20',
        ]);

        $skpd->update([
            'nama' => $request->nama,
            'singkatan' => $request->singkatan,
        ]);

        // Ubah menjadi back() agar tidak error dan filter tidak hilang
        return back()->with('sukses', 'Data SKPD berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $skpd = Skpd::findOrFail($id);
        
        // Cek jika SKPD masih digunakan di penerusan
        if (\App\Models\PenerusanSkpd::where('id_skpd', $skpd->id)->exists()) {
            return back()->with('error', 'Gagal menghapus. SKPD ini masih memiliki riwayat penerusan usulan.');
        }
        
        $skpd->delete();
        return back()->with('sukses', 'Data SKPD berhasil dihapus.');
    }

    public function toggleAktif($id)
    {
        $skpd = Skpd::findOrFail($id);
        $skpd->update(['aktif' => !$skpd->aktif]);
        return back()->with('sukses', 'Status SKPD berhasil diubah.');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file_excel' => 'required|mimes:xlsx,xls,csv|max:5120'
        ]);

        try {
            $tenantId = auth()->user()->tenant_id ?? 1;
            Excel::import(new SkpdImport($tenantId), $request->file('file_excel'));
            return back()->with('sukses', 'Data SKPD berhasil diimport dari Excel.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal import: ' . $e->getMessage());
        }
    }

    public function export()
    {
        $tenantId = auth()->user()->tenant_id ?? 1;
        return Excel::download(new \App\Exports\SkpdExport($tenantId), 'data-skpd-' . date('Ymd') . '.xlsx');
    }

    public function semua(Request $request)
    {
        $user = $request->user();
        $search = $request->query('q');
        $status = $request->query('status');

        $query = \App\Models\PenerusanSkpd::with(['usulan.wilayah', 'usulan.itemKamus', 'usulan.warga'])
            ->where('id_skpd', $user->id_skpd)
            ->orderByDesc('tanggal_terus');

        if ($search) {
            $query->whereHas('usulan', function($q) use ($search) {
                $q->where('kode_ayo', 'ilike', "%{$search}%")
                  ->orWhere('permasalahan', 'ilike', "%{$search}%");
            });
        }

        if ($status) {
            $query->where('status_tanggapan', $status);
        }

        $penerusan = $query->paginate(20)->withQueryString();

        $stats = [
            'total' => \App\Models\PenerusanSkpd::where('id_skpd', $user->id_skpd)->count(),
            'menunggu' => \App\Models\PenerusanSkpd::where('id_skpd', $user->id_skpd)->where('status_tanggapan', 'MENUNGGU')->count(),
        ];

        return view('operator.skpd.semua', compact('penerusan', 'stats', 'search', 'status'));
    }

    public function statistik()
    {
        $user = auth()->user();
        $penerusan = \App\Models\PenerusanSkpd::with('usulan')->where('id_skpd', $user->id_skpd)->get();

        $stats = [
            'total' => $penerusan->count(),
            'anggaran' => $penerusan->sum(function($p) {
                return ($p->usulan->pembiayaan_kelurahan ?? 0) + ($p->usulan->pembiayaan_pd ?? 0) + ($p->usulan->pembiayaan_lain ?? 0);
            }),
        ];

        $statusData = $penerusan->groupBy('status_tanggapan.value')->map->count();

        return view('operator.skpd.statistik', compact('stats', 'statusData'));
    }
}