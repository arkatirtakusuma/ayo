<?php

namespace App\Http\Controllers;

use App\Models\ItemKamusUsulan;
use App\Models\KategoriItem;
use Illuminate\Http\Request;

class AdminKamusController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $search = $request->query('q');
        $tahun = $request->query('tahun', \App\Models\Usulan::max('tahun_siklus') ?? 2027);
        $kategoriFilter = $request->query('kategori');

        // 1. Ambil data Kategori untuk Dropdown
        $kategoris = \App\Models\KategoriItem::where('tenant_id', $tenantId)
            ->where('tahun_kamus', $tahun)
            ->where('aktif', true)
            ->orderBy('nama_kategori')
            ->get();

        // 2. Hitung Statistik
        $stats = [
            'total_item' => \App\Models\ItemKamusUsulan::where('tenant_id', $tenantId)->where('tahun_kamus', $tahun)->count(),
            'total_terpakai' => \App\Models\ItemKamusUsulan::where('tenant_id', $tenantId)
                ->where('tahun_kamus', $tahun)
                ->whereHas('usulan', fn($q) => $q->where('tahun_siklus', $tahun))->count(),
        ];

        // 3. Query Tabel Utama dengan Sorting Kode (XX.YY)
        $query = \App\Models\ItemKamusUsulan::where('tenant_id', $tenantId)
            ->where('tahun_kamus', $tahun)
            ->with('kategori')
            ->withCount(['usulan' => fn($q) => $q->where('tahun_siklus', $tahun)])
            ->orderByRaw("
                CASE 
                    WHEN kode ~ '^[0-9]+\.[0-9]+$' THEN CAST(SPLIT_PART(kode, '.', 1) AS INTEGER)
                    ELSE 999999 
                END ASC
            ")
            ->orderByRaw("
                CASE 
                    WHEN kode ~ '^[0-9]+\.[0-9]+$' THEN CAST(SPLIT_PART(kode, '.', 2) AS INTEGER)
                    ELSE 999999 
                END ASC
            ");

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('nama_item', 'ilike', "%{$search}%")
                  ->orWhere('kode', 'ilike', "%{$search}%");
            });
        }

        if ($kategoriFilter) {
            $query->where('id_kategori_item', $kategoriFilter);
        }

        $items = $query->paginate(20)->withQueryString();

        // 4. Ambil data untuk Dropdown Filter & Form
        $allItems = \App\Models\ItemKamusUsulan::where('tenant_id', $tenantId)
            ->where('tahun_kamus', $tahun)
            ->orderBy('kode')
            ->get(['kode', 'nama_item']);

        $allSkpd = \App\Models\Skpd::where('tenant_id', $tenantId)
            ->where('aktif', true)
            ->orderBy('nama')
            ->get();

        // 5. Return View (AJAX atau Normal)
        if ($request->ajax()) {
            return view('operator.admin._table-kamus', compact('items'))->render();
        }

        return view('operator.admin.kamus', compact('items', 'stats', 'search', 'tahun', 'kategoris', 'kategoriFilter', 'allSkpd', 'allItems'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tahun_kamus' => 'required|integer',
            'id_kategori_item' => 'required|exists:kategori_item,id',
            'nama_item' => 'required|string|max:255',
            'kode' => 'nullable|string|max:20',
            'definisi_operasional' => 'nullable|string',
            'syarat_ketentuan' => 'nullable|string',
            'harga_satuan_min' => 'nullable|numeric',
            'harga_satuan_max' => 'nullable|numeric',
            'harga_satuan_teks' => 'nullable|string',
            'satuan' => 'nullable|string|max:50',
            'status_perubahan' => 'required|in:BARU,BERUBAH,TETAP',
            'kewenangan' => 'nullable|string|in:KELURAHAN,KECAMATAN,SKPD,KOTA',
            'id_skpd_pelaksana' => 'nullable|exists:skpd,id',
        ]);

        $tenantId = auth()->user()->tenant_id;
        $tahun = $request->tahun_kamus;
        $kategori = KategoriItem::findOrFail($request->id_kategori_item);

        // Generate Kode (XX.YY)
        $kode = $request->kode;
        if (empty($kode)) {
            // Abaikan input manual dari form, paksa sistem membuat format Kategori.Urutan
            $prefixKategori = $kategori->kode_kategori ?? '99';
            
            $lastItem = ItemKamusUsulan::where('tenant_id', $tenantId)
                ->where('tahun_kamus', $tahun)
                ->where('id_kategori_item', $kategori->id)
                ->whereRaw("kode ~ '^[0-9.]+$'")
                ->orderByRaw("CAST(SPLIT_PART(kode, '.', 2) AS INTEGER) DESC")
                ->first();

            $nextNum = 1;
            if ($lastItem && str_contains($lastItem->kode, '.')) {
                $nextNum = ((int) explode('.', $lastItem->kode)[1]) + 1;
            }
            $kode = $prefixKategori . '.' . str_pad($nextNum, 2, '0', STR_PAD_LEFT);
        }

        // Simpan Item Kamus (PASTIKAN 'kode' => $kode MASUK DI SINI)
        $item = ItemKamusUsulan::create([
            'tenant_id' => $tenantId,
            'tahun_kamus' => $tahun,
            'id_kategori_item' => $kategori->id,
            'kode' => $kode, // <-- INI YANG TADI TERLEWAT
            'urutan_dalam_kategori' => 1,
            'nama_item' => $request->nama_item,
            'definisi_operasional' => $request->definisi_operasional,
            'syarat_ketentuan' => $request->syarat_ketentuan,
            'harga_satuan_min' => $request->harga_satuan_min,
            'harga_satuan_max' => $request->harga_satuan_max,
            'harga_satuan_teks' => $request->harga_satuan_teks,
            'satuan' => $request->satuan,
            'status_perubahan' => $request->status_perubahan,
            'aktif' => true,
        ]);

        // Simpan Kewenangan & SKPD
        if ($request->kewenangan) {
            \App\Models\ItemKriteriaKewenangan::create([
                'tenant_id' => $tenantId,
                'id_item' => $item->id,
                'prioritas' => 1,
                'nama_kriteria' => 'Kewenangan Default Sistem',
                'tipe_evaluasi' => 'MANUAL',
                'kewenangan_hasil' => $request->kewenangan,
                'id_skpd_pelaksana' => $request->kewenangan === 'SKPD' ? $request->id_skpd_pelaksana : null,
                'is_default' => true,
                'aktif' => true,
            ]);
        }

        return back()->with('sukses', 'Item Kamus berhasil ditambahkan dengan Kode: ' . $kode);
    }

    public function show($id)
    {
        $item = ItemKamusUsulan::with(['kategori', 'kriteria.skpdPelaksana'])->findOrFail($id);
        
        // Hitung total penggunaan sepanjang masa untuk halaman detail
        $totalPenggunaan = $item->usulan()->count();
        $penggunaanTahunIni = $item->usulan()->where('tahun_siklus', $item->tahun_kamus)->count();

        return view('operator.admin.kamus-show', compact('item', 'totalPenggunaan', 'penggunaanTahunIni'));
    }

    // 2. Method Edit
    public function edit($id)
    {
        $item = ItemKamusUsulan::with('kriteria')->findOrFail($id);
        $tenantId = auth()->user()->tenant_id ?? 1;
        $tahun = $item->tahun_kamus;
        
        $kategoris = KategoriItem::where('tenant_id', $tenantId)->where('tahun_kamus', $tahun)->orderBy('nama_kategori')->get();
        $bidangUrusans = \App\Models\BidangUrusan::where('tenant_id', $tenantId)->orderBy('nama')->get();
        
        // TAMBAHKAN INI
        $allSkpd = \App\Models\Skpd::where('tenant_id', $tenantId)->where('aktif', true)->orderBy('nama')->get();
        
        return view('operator.admin.kamus-edit', compact('item', 'kategoris', 'bidangUrusans', 'tahun', 'allSkpd'));
    }

    // 3. Method Update
    public function update(Request $request, $id)
    {
        $item = ItemKamusUsulan::findOrFail($id);
        
        $request->validate([
            'nama_item' => 'required|string|max:255',
            'id_kategori_item' => 'required|exists:kategori_item,id',
            'syarat_ketentuan' => 'nullable|string',
            'harga_satuan_teks' => 'nullable|string', // Tambahkan validasi
            'kewenangan' => 'nullable|string|in:KELURAHAN,KECAMATAN,SKPD,KOTA',
            'id_skpd_pelaksana' => 'nullable|exists:skpd,id', // Tambahkan validasi
        ]);

        $item->update([
            'nama_item' => $request->nama_item,
            'id_kategori_item' => $request->id_kategori_item,
            'definisi_operasional' => $request->definisi_operasional,
            'syarat_ketentuan' => $request->syarat_ketentuan,
            'harga_satuan_min' => $request->harga_satuan_min,
            'harga_satuan_max' => $request->harga_satuan_max,
            'harga_satuan_teks' => $request->harga_satuan_teks, // Simpan teks harga
            'satuan' => $request->satuan,
        ]);

        if ($request->kewenangan) {
            \App\Models\ItemKriteriaKewenangan::updateOrCreate(
                ['id_item' => $item->id, 'is_default' => true],
                [
                    'tenant_id' => auth()->user()->tenant_id ?? 1,
                    'prioritas' => 1,
                    'nama_kriteria' => 'Kewenangan Default',
                    'tipe_evaluasi' => 'MANUAL',
                    'kewenangan_hasil' => $request->kewenangan,
                    'id_skpd_pelaksana' => $request->kewenangan === 'SKPD' ? $request->id_skpd_pelaksana : null, // Simpan SKPD
                    'aktif' => true,
                ]
            );
        }

        return redirect()->route('operator.bappeda.kamus.index')->with('sukses', 'Item Kamus berhasil diperbarui.');
    }

    // 4. Method Destroy
    public function destroy($id)
    {
        $item = ItemKamusUsulan::findOrFail($id);
        $item->delete();
        return back()->with('sukses', 'Item Kamus berhasil dihapus.');
    }

    public function toggleAktif($id)
    {
        $item = ItemKamusUsulan::findOrFail($id);
        $item->update(['aktif' => !$item->aktif]);
        return back()->with('sukses', 'Status item kamus berhasil diubah.');
    }

    public function generateEmbedding(Request $request)
    {
        try {
            $tahun = $request->input('tahun', 2027);
            
            // Panggil Service AI Anda. 
            // Pastikan method embedSemuaKamus() di AiMatchingService mengembalikan array hasil (misal: ['sukses' => 150, 'gagal' => 8])
            $aiSvc = app(\App\Services\AiMatchingService::class);
            $hasil = $aiSvc->embedSemuaKamus($tahun, false); 
            
            // Jika hasilnya array, kita bisa format pesan suksesnya
            $pesan = is_array($hasil) 
                ? "Berhasil memproses " . ($hasil['total'] ?? 'semua') . " item kamus."
                : "Proses embedding AI selesai.";

            return back()->with('sukses', $pesan);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Embedding Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal memproses AI: ' . $e->getMessage());
        }
    }

    public function export(Request $request)
    {
        $tenantId = auth()->user()->tenant_id ?? 1;
        $tahun = $request->query('tahun', 2027);
        
        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\KamusExport($tenantId, $tahun), 
            "kamus-usulan-{$tahun}-" . date('Ymd') . ".xlsx"
        );
    }

    public function import(Request $request)
    {
        $request->validate([
            'file_excel' => 'required|mimes:xlsx,xls,csv|max:5120',
            'tahun_kamus' => 'required|integer'
        ]);

        try {
            $tenantId = auth()->user()->tenant_id ?? 1;
            \Maatwebsite\Excel\Facades\Excel::import(
                new \App\Imports\KamusImport($tenantId, $request->tahun_kamus), 
                $request->file('file_excel')
            );
            return back()->with('sukses', 'Data Kamus berhasil diimport dari Excel.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal import: ' . $e->getMessage());
        }
    }
}