<?php

namespace App\Http\Controllers;

use App\Models\Wilayah;
use Illuminate\Http\Request;
use App\Imports\WilayahImport;
use Maatwebsite\Excel\Facades\Excel;

class AdminWilayahController extends Controller
{
    public function index(Request $request)
    {
        // =====================================================
        // 1. IDENTITAS TENANT DAN PARAMETER FILTER
        // =====================================================
        $tenantId = auth()->user()->tenant_id ?? 1;

        $search = $request->query('q');
        $levelFilter = $request->query('level');
        // =====================================================
        // 2. QUERY DASAR DATA WILAYAH
        // =====================================================
        $query = Wilayah::where('tenant_id', $tenantId)
            ->whereIn('level', [
                'KECAMATAN',
                'KELURAHAN',
                'KAMPUNG'
            ])
            ->with('induk');
        // =====================================================
        // 3. FILTER BERDASARKAN NAMA WILAYAH
        // =====================================================
        if (!empty($search)) {
            $query->where('nama', 'ilike', '%' . $search . '%');
        }
        // =====================================================
        // 4. FILTER BERDASARKAN LEVEL WILAYAH
        // =====================================================
        if (!empty($levelFilter) && in_array($levelFilter, [
            'KECAMATAN',
            'KELURAHAN',
            'KAMPUNG'
        ])) {
            $query->where('level', $levelFilter);
        }
        // =====================================================
        // 5. PENGURUTAN HIERARKI DAN NOMOR KODE
        // =====================================================
        // Urutan hierarki:
        // Kecamatan -> Kelurahan -> Kampung
        $query->orderByRaw("
            CASE
                WHEN level = 'KECAMATAN' THEN 1
                WHEN level = 'KELURAHAN' THEN 2
                WHEN level = 'KAMPUNG' THEN 3
                ELSE 4
            END ASC
        ");

        // Pengurutan nomor kode secara numerik.
        // Contoh KMP-001, KMP-002, KMP-010, KMP-100.
        $query->orderByRaw("
            CASE
                WHEN kode ~ '^[A-Za-z]+-[0-9]+$'
                THEN CAST(SPLIT_PART(kode, '-', 2) AS INTEGER)
                ELSE 999999
            END ASC
        ");

        // Jika nomor kode sama atau tidak tersedia,
        // urutkan berdasarkan nama.
        $query->orderBy('nama', 'asc');
        // =====================================================
        // 6. PAGINATION
        // =====================================================
        $wilayah = $query->paginate(20)->withQueryString();
        // =====================================================
        // 7. RESPONS AJAX: HANYA TABEL
        // =====================================================
        if ($request->ajax()) {

            return view(
                'operator.admin._table',
                compact('wilayah')
            );

        }
        // =====================================================
        // 8. DATA PENDUKUNG HALAMAN UTAMA
        // =====================================================
        $kecamatan = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KECAMATAN')
            ->orderBy('nama')
            ->get();
        $kelurahan = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KELURAHAN')
            ->with('induk')
            ->orderBy('nama')
            ->get();
        $allWilayah = Wilayah::where('tenant_id', $tenantId)
            ->whereIn('level', [
                'KECAMATAN',
                'KELURAHAN',
                'KAMPUNG'
            ])
            ->orderBy('nama')
            ->get();
        // =====================================================
        // 9. TAMPILKAN HALAMAN UTAMA
        // =====================================================
        return view(
            'operator.admin.wilayah',
            compact(
                'wilayah',
                'kecamatan',
                'kelurahan',
                'allWilayah',
                'search',
                'levelFilter'
            )
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            'level' => 'required|in:KECAMATAN,KELURAHAN,KAMPUNG',
            'nama' => 'required|string|max:100',
            'id_induk' => 'required_if:level,KELURAHAN,KAMPUNG|nullable|exists:wilayah,id',
        ]);

        $tenantId = auth()->user()->tenant_id ?? 1;

        if ($request->level === 'KECAMATAN') {
            $maxKode = Wilayah::where('tenant_id', $tenantId)
                ->where('level', 'KECAMATAN')
                ->where('kode', 'like', 'KEC-%')
                ->selectRaw("MAX(CAST(SUBSTRING(kode FROM 5) AS INTEGER)) as max_num")
                ->value('max_num');
            $nextNum = ($maxKode ?? 0) + 1;
            $kode = 'KEC-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
            $idInduk = null;
        } elseif ($request->level === 'KELURAHAN') {
            $maxKode = Wilayah::where('tenant_id', $tenantId)
                ->where('level', 'KELURAHAN')
                ->where('kode', 'like', 'KEL-%')
                ->selectRaw("MAX(CAST(SUBSTRING(kode FROM 5) AS INTEGER)) as max_num")
                ->value('max_num');
            $nextNum = ($maxKode ?? 0) + 1;
            $kode = 'KEL-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
            $idInduk = $request->id_induk;
        } else {
            $maxKode = Wilayah::where('tenant_id', $tenantId)
                ->where('level', 'KAMPUNG')
                ->where('kode', 'like', 'KMP-%')
                ->selectRaw("MAX(CAST(SUBSTRING(kode FROM 5) AS INTEGER)) as max_num")
                ->value('max_num');
            $nextNum = ($maxKode ?? 0) + 1;
            $kode = 'KMP-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
            $idInduk = $request->id_induk;
        }

        Wilayah::create([
            'tenant_id' => $tenantId,
            'level' => $request->level,
            'kode' => $kode,
            'nama' => $request->nama,
            'id_induk' => $idInduk,
            'aktif' => true,
        ]);

        return back()->with('sukses', 'Data wilayah berhasil ditambahkan dengan Kode: ' . $kode);
    }

    public function edit($id)
    {
        $wilayah = Wilayah::findOrFail($id);
        $tenantId = auth()->user()->tenant_id ?? 1;
        $kecamatan = Wilayah::where('tenant_id', $tenantId)->where('level', 'KECAMATAN')->get();
        $kelurahan = Wilayah::where('tenant_id', $tenantId)->where('level', 'KELURAHAN')->with('induk')->get();
        
        return view('operator.admin.wilayah-edit', compact('wilayah', 'kecamatan', 'kelurahan'));
    }

    public function toggleAktif($id)
    {
        $wilayah = Wilayah::findOrFail($id);
        $wilayah->update(['aktif' => !$wilayah->aktif]);
        return back()->with('sukses', 'Status wilayah berhasil diubah.');
    }

    public function update(Request $request, $id)
    {
        $wilayah = Wilayah::findOrFail($id);
        
        $request->validate([
            'nama' => 'required|string|max:100',
            'id_induk' => 'required_if:level,KELURAHAN,KAMPUNG|nullable|exists:wilayah,id',
        ], [], [
            'id_induk' => 'Induk Wilayah',
            'nama' => 'Nama Wilayah',
        ]);

        $wilayah->update([
            'nama' => $request->nama,
            'id_induk' => in_array($wilayah->level, ['KELURAHAN', 'KAMPUNG']) ? $request->id_induk : null,
        ]);

        return back()->with('sukses', 'Data wilayah berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $wilayah = Wilayah::findOrFail($id);
        
        if (Wilayah::where('id_induk', $wilayah->id)->exists()) {
            $childLabel = $wilayah->level === 'KECAMATAN' ? label_kelurahan() : label_kampung();
            return back()->with('error', 'Gagal menghapus. ' . $wilayah->nama . ' ini masih memiliki ' . $childLabel . '.');
        }

        $wilayah->delete();
        return back()->with('sukses', 'Data wilayah berhasil dihapus.');
    }

    public function import(Request $request)
    {
        $request->validate(['file_excel' => 'required|mimes:xlsx,xls,csv|max:5120']);

        try {
            $tenantId = auth()->user()->tenant_id ?? 1;
            Excel::import(new WilayahImport($tenantId), $request->file('file_excel'));
            return back()->with('sukses', 'Data wilayah berhasil diimport dari Excel.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal import: ' . $e->getMessage());
        }
    }

    public function export()
    {
        $tenantId = auth()->user()->tenant_id ?? 1;
        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\WilayahExport($tenantId), 'data-wilayah-' . date('Ymd') . '.xlsx');
    }
}