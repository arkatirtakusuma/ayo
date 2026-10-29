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
        $tenantId = auth()->user()->tenant_id ?? 1;
        $search = $request->query('q');
        $levelFilter = $request->query('level');

        $query = Wilayah::where('tenant_id', $tenantId)
            ->whereIn('level', ['KECAMATAN', 'KELURAHAN'])
            ->with('induk')
            ->orderByRaw("CASE WHEN level = 'KECAMATAN' THEN 1 ELSE 2 END")
            ->orderBy('nama');

        if ($search) {
            $query->where('nama', 'ilike', "%{$search}%");
        }

        if ($levelFilter && in_array($levelFilter, ['KECAMATAN', 'KELURAHAN'])) {
            $query->where('level', $levelFilter);
        }

        $wilayah = $query->paginate(20)->withQueryString();

        // JIKA REQUEST DARI AJAX, HANYA KEMBALIKAN TABELNYA
        if ($request->ajax()) {
            return view('operator.admin._table', compact('wilayah'))->render();
        }

        $kecamatan = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KECAMATAN')
            ->where('aktif', true)
            ->orderBy('nama')
            ->get();

        $allWilayah = Wilayah::where('tenant_id', $tenantId)
            ->whereIn('level', ['KECAMATAN', 'KELURAHAN'])
            ->orderBy('nama')
            ->get();

        return view('operator.admin.wilayah', compact('wilayah', 'kecamatan', 'allWilayah', 'search', 'levelFilter'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'level' => 'required|in:KECAMATAN,KELURAHAN',
            'nama' => 'required|string|max:100',
            'id_induk' => 'required_if:level,KELURAHAN|nullable|exists:wilayah,id',
        ], [], [
            'id_induk' => 'Induk ' . label_wilayah(),
            'nama' => 'Nama ' . label_wilayah(),
        ]);

        $kode = $request->level === 'KECAMATAN' 
            ? 'KEC-' . strtoupper(substr(uniqid(), -5)) 
            : 'KEL-' . strtoupper(substr(uniqid(), -5));

        Wilayah::create([
            'tenant_id' => auth()->user()->tenant_id ?? 1,
            'level' => $request->level,
            'kode' => $kode,
            'nama' => $request->nama,
            'id_induk' => $request->level === 'KELURAHAN' ? $request->id_induk : null,
        ]);

        return back()->with('sukses', 'Data wilayah berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $wilayah = Wilayah::findOrFail($id);
        $tenantId = auth()->user()->tenant_id ?? 1;
        $kecamatan = Wilayah::where('tenant_id', $tenantId)->where('level', 'KECAMATAN')->get();
        
        return view('operator.admin.wilayah-edit', compact('wilayah', 'kecamatan'));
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
            'id_induk' => 'required_if:level,KELURAHAN|nullable|exists:wilayah,id',
        ], [], [
            'id_induk' => 'Induk ' . label_wilayah(),
            'nama' => 'Nama ' . label_wilayah(),
        ]);

        $wilayah->update([
            'nama' => $request->nama,
            'id_induk' => $wilayah->level === 'KELURAHAN' ? $request->id_induk : null,
        ]);

        return redirect()->route('admin.wilayah.index')->with('sukses', 'Data wilayah berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $wilayah = Wilayah::findOrFail($id);
        
        // Cek jika Kecamatan masih punya Kelurahan
        if ($wilayah->level === 'KECAMATAN' && Wilayah::where('id_induk', $wilayah->id)->exists()) {
            return back()->with('error', 'Gagal menghapus. Kecamatan ini masih memiliki Kelurahan.');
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