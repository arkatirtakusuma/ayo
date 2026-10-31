<?php

namespace App\Http\Controllers;

use App\Models\KategoriItem;
use Illuminate\Http\Request;

class AdminKategoriController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $search = $request->query('q');
        $tahun = \App\Models\Usulan::max('tahun_siklus') ?? 2027;

        // Tambahkan withCount('items') untuk menghitung jumlah item kamus di tiap kategori
        $query = KategoriItem::withCount('items')
            ->where('tenant_id', $tenantId)
            ->where('tahun_kamus', $tahun)
            ->orderByRaw("CASE WHEN kode_kategori ~ '^[0-9]+$' THEN CAST(kode_kategori AS INTEGER) ELSE 999999 END ASC");

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('nama_kategori', 'ilike', "%{$search}%")
                  ->orWhere('kode_kategori', 'ilike', "%{$search}%");
            });
        }

        $kategoris = $query->paginate(20)->withQueryString();

        // Hitung Statistik
        $stats = [
            'total_kategori' => KategoriItem::where('tenant_id', $tenantId)->where('tahun_kamus', $tahun)->count(),
            'total_item' => \App\Models\ItemKamusUsulan::where('tenant_id', $tenantId)->where('tahun_kamus', $tahun)->count(),
        ];

        if ($request->ajax()) {
            return view('operator.admin._table-kategori', compact('kategoris'))->render();
        }

        return view('operator.admin.kategori', compact('kategoris', 'search', 'tahun', 'stats'));
    }

    public function show($id)
    {
        // Ubah logika orderBy untuk item kamus
        $kategori = KategoriItem::with(['items' => function($q) {
            $q->orderByRaw("
                CASE 
                    WHEN kode ~ '^[0-9]+\.[0-9]+$' THEN CAST(SPLIT_PART(kode, '.', 2) AS INTEGER)
                    ELSE 999999 
                END ASC
            ");
        }])->findOrFail($id);

        return view('operator.admin.kategori-show', compact('kategori'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_kategori' => 'required|string|max:255',
            'kode_kategori' => 'nullable|string|max:10', // Tambahkan validasi kode
        ]);

        $tenantId = auth()->user()->tenant_id;
        $tahun = $request->input('tahun_kamus', 2027);

        // Logika Kode Kategori (Angka 01, 02, dst)
        $kode = $request->kode_kategori;
        if (empty($kode)) {
            // Cari angka tertinggi yang ada di database
            $lastKat = KategoriItem::where('tenant_id', $tenantId)
                ->where('tahun_kamus', $tahun)
                ->orderByRaw('CAST(kode_kategori AS INTEGER) DESC')
                ->first();
                
            $nextNum = $lastKat ? ((int)$lastKat->kode_kategori + 1) : 1;
            $kode = str_pad($nextNum, 2, '0', STR_PAD_LEFT); // Hasil: 01, 02, dst
        } else {
            // Jika input manual, pastikan minimal 2 digit (misal ketik "1" jadi "01")
            $kode = str_pad($kode, 2, '0', STR_PAD_LEFT);
        }

        KategoriItem::create([
            'tenant_id' => $tenantId,
            'tahun_kamus' => $tahun,
            'kode_kategori' => $kode,
            'nama_kategori' => $request->nama_kategori,
            'id_sub_kegiatan' => null, 
            'aktif' => true,
        ]);

        return back()->with('sukses', 'Kategori berhasil ditambahkan dengan Kode: ' . $kode);
    }

    public function toggleAktif($id)
    {
        $kategori = KategoriItem::findOrFail($id);
        $kategori->update(['aktif' => !$kategori->aktif]);
        return back()->with('sukses', 'Status kategori berhasil diubah.');
    }

    public function destroy($id)
    {
        $kategori = KategoriItem::findOrFail($id);
        
        // Cek apakah masih ada item kamus yang menggunakan kategori ini
        if ($kategori->items()->exists()) {
            return back()->with('error', 'Gagal menghapus. Kategori ini masih digunakan oleh Item Kamus.');
        }

        $kategori->delete();
        return back()->with('sukses', 'Kategori berhasil dihapus.');
    }

    public function export(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahun = $request->query('tahun', \App\Models\Usulan::max('tahun_siklus') ?? 2027);
        
        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\KategoriExport($tenantId, $tahun), 
            "kategori-kamus-{$tahun}-" . date('Ymd') . ".xlsx"
        );
    }

    public function import(Request $request)
    {
        $request->validate([
            'file_excel' => 'required|mimes:xlsx,xls,csv|max:5120',
            'tahun_kamus' => 'required|integer'
        ]);

        try {
            $tenantId = auth()->user()->tenant_id;
            \Maatwebsite\Excel\Facades\Excel::import(
                new \App\Imports\KategoriImport($tenantId, $request->tahun_kamus), 
                $request->file('file_excel')
            );
            return back()->with('sukses', 'Data Kategori berhasil diimport dari Excel.');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Import Kategori Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal import: ' . $e->getMessage());
        }
    }
}