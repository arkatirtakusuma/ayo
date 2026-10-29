<?php

namespace App\Http\Controllers;

use App\Models\Skpd;
use Illuminate\Http\Request;

class AdminSkpdController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = auth()->user()->tenant_id ?? 1;
        $search = $request->query('q');

        $query = Skpd::where('tenant_id', $tenantId)->orderBy('nama');

        if ($search) {
            $query->where('nama', 'ilike', "%{$search}%");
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

        Skpd::create([
            'tenant_id' => auth()->user()->tenant_id ?? 1,
            'nama' => $request->nama,
            'singkatan' => $request->singkatan,
            'is_aktif' => true,
        ]);

        return back()->with('sukses', 'SKPD berhasil ditambahkan.');
    }

    public function toggleAktif($id)
    {
        $skpd = Skpd::findOrFail($id);
        $skpd->update(['is_aktif' => !$skpd->is_aktif]);
        return back()->with('sukses', 'Status SKPD berhasil diubah.');
    }

    public function update(Request $request, $id)
    {
        $skpd = Skpd::findOrFail($id);
        $skpd->update($request->validate([
            'nama' => 'required|string|max:150',
            'singkatan' => 'nullable|string|max:20',
        ]));
        return back()->with('sukses', 'SKPD berhasil diperbarui.');
    }

    public function edit($id)
    {
        $skpd = \App\Models\Skpd::findOrFail($id);
        return view('operator.admin.skpd-edit', compact('skpd'));
    }

    public function destroy($id)
    {
        $skpd = \App\Models\Skpd::findOrFail($id);
        $skpd->delete();
        return back()->with('sukses', 'Data SKPD berhasil dihapus.');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file_excel' => 'required|mimes:xlsx,xls,csv|max:5120'
        ]);

        try {
            $tenantId = auth()->user()->tenant_id ?? 1;
            \Maatwebsite\Excel\Facades\Excel::import(new \App\Imports\SkpdImport($tenantId), $request->file('file_excel'));
            return back()->with('sukses', 'Data SKPD berhasil diimport dari Excel.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal import: ' . $e->getMessage());
        }
    }

    public function export()
    {
        $tenantId = auth()->user()->tenant_id ?? 1;
        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\SkpdExport($tenantId), 'data-skpd-' . date('Ymd') . '.xlsx');
    }
}