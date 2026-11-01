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
        $tahun = (int) $request->query('tahun', tahun_siklus_aktif());
        $kamusService  = app(\App\Services\KamusService::class);
        $tahunTersedia = $kamusService->listTahun();
        $isReadonly    = ! $kamusService->tahunBisaDiubah($tahun);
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

        // v17.0: Kategori dari semua tahun editable (untuk dropdown Tambah)
        $tahunEditable = $tahunTersedia
        ->filter(fn ($t) => $t->status !== \App\Enums\StatusKamusTahun::CLOSED)
        ->pluck('tahun');

        $kategorisEditable = \App\Models\KategoriItem::where('tenant_id', $tenantId)
        ->whereIn('tahun_kamus', $tahunEditable)
        ->where('aktif', true)
        ->orderBy('tahun_kamus', 'desc')
        ->orderBy('nama_kategori')
        ->get(['id', 'kode_kategori', 'nama_kategori', 'tahun_kamus']);

        $allSkpd = \App\Models\Skpd::where('tenant_id', $tenantId)
            ->where('aktif', true)
            ->orderBy('nama')
            ->get();

        // 5. Return View (AJAX atau Normal) — kirim $isReadonly ke keduanya
        if ($request->ajax()) {
            return view('operator.admin._table-kamus', compact('items', 'isReadonly'))->render();
        }

        return view('operator.admin.kamus', compact(
            'items', 'stats', 'search', 'tahun',
            'kategoris', 'kategoriFilter', 'allSkpd', 'allItems',
            'tahunTersedia', 'isReadonly',
            'kategorisEditable'
        ));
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
            'kewenangan' => 'nullable|string|in:KELURAHAN,KECAMATAN,SKPD,KOTA',
            'id_skpd_pelaksana' => 'nullable|exists:skpd,id',
        ]);

        $tenantId = auth()->user()->tenant_id;
        $tahun = (int) $request->tahun_kamus;

        // ===== GUARD v17.0: tolak tambah jika tahun CLOSED =====
        $kamusService = app(\App\Services\KamusService::class);
        if (! $kamusService->tahunBisaDiubah($tahun)) {
            return back()->withErrors(['tahun_kamus' => "Tahun {$tahun} sudah ditutup. Tidak bisa menambah item."])->withInput();
        }

        $kategori = KategoriItem::findOrFail($request->id_kategori_item);

        // ===== VALIDASI v17.0: kategori harus dari tahun yang sama =====
        if ((int) $kategori->tahun_kamus !== $tahun) {
            return back()->withErrors(['id_kategori_item' => "Kategori tahun {$kategori->tahun_kamus} tidak sesuai dengan tahun kamus {$tahun}."])->withInput();
        }

        // Generate Kode (XX.YY)
        $kode = $request->kode;
        if (empty($kode)) {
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

        // Simpan Item Kamus
        $item = ItemKamusUsulan::create([
            'tenant_id' => $tenantId,
            'tahun_kamus' => $tahun,
            'id_kategori_item' => $kategori->id,
            'kode' => $kode,
            'urutan_dalam_kategori' => 1,
            'nama_item' => $request->nama_item,
            'definisi_operasional' => $request->definisi_operasional,
            'syarat_ketentuan' => $request->syarat_ketentuan,
            'harga_satuan_min' => $request->harga_satuan_min,
            'harga_satuan_max' => $request->harga_satuan_max,
            'harga_satuan_teks' => $request->harga_satuan_teks,
            'satuan' => $request->satuan,
            'status_perubahan' => 'BARU',
            'aktif' => true,
        ]);

        // ===== v17.0: Generate kode_konsep otomatis =====
        if (method_exists($item, 'generateKodeKonsep')) {
            $item->forceFill(['kode_konsep' => $item->generateKodeKonsep()])->save();
        }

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

        $totalPenggunaan = $item->usulan()->count();
        $penggunaanTahunIni = $item->usulan()->where('tahun_siklus', $item->tahun_kamus)->count();

        return view('operator.admin.kamus-show', compact('item', 'totalPenggunaan', 'penggunaanTahunIni'));
    }

    public function timeline($id)
    {
        $item = ItemKamusUsulan::with('kategori')->findOrFail($id);
        $kamusService = app(\App\Services\KamusService::class);
        $versiList = $kamusService->timeline($item);

        return view('operator.admin.kamus-timeline', compact('item', 'versiList'));
    }

    public function edit($id)
    {
        $item = ItemKamusUsulan::with('kriteria')->findOrFail($id);
        $tenantId = auth()->user()->tenant_id ?? 1;
        $tahun = $item->tahun_kamus;

        // ===== GUARD v17.0: tolak edit jika tahun CLOSED =====
        $kamusService = app(\App\Services\KamusService::class);
        if (! $kamusService->tahunBisaDiubah($tahun)) {
            return redirect()
                ->route('operator.bappeda.kamus.index', ['tahun' => $tahun])
                ->with('error', "Tahun {$tahun} sudah ditutup. Item tidak bisa diedit.");
        }

        $kategoris = KategoriItem::where('tenant_id', $tenantId)->where('tahun_kamus', $tahun)->orderBy('nama_kategori')->get();
        $bidangUrusans = \App\Models\BidangUrusan::where('tenant_id', $tenantId)->orderBy('nama')->get();
        $allSkpd = \App\Models\Skpd::where('tenant_id', $tenantId)->where('aktif', true)->orderBy('nama')->get();

        return view('operator.admin.kamus-edit', compact('item', 'kategoris', 'bidangUrusans', 'tahun', 'allSkpd'));
    }

    public function update(Request $request, $id)
    {
        $item = ItemKamusUsulan::findOrFail($id);

        // ===== GUARD v17.0: tolak update jika tahun CLOSED =====
        $kamusService = app(\App\Services\KamusService::class);
        if (! $kamusService->tahunBisaDiubah($item->tahun_kamus)) {
            return redirect()
                ->route('operator.bappeda.kamus.index', ['tahun' => $item->tahun_kamus])
                ->with('error', "Tahun {$item->tahun_kamus} sudah ditutup. Item tidak bisa diubah.");
        }

        $request->validate([
            'nama_item' => 'required|string|max:255',
            'id_kategori_item' => 'required|exists:kategori_item,id',
            'syarat_ketentuan' => 'nullable|string',
            'harga_satuan_teks' => 'nullable|string',
            'status_perubahan' => 'nullable|in:TETAP,BERUBAH',
            'kewenangan' => 'nullable|string|in:KELURAHAN,KECAMATAN,SKPD,KOTA',
            'id_skpd_pelaksana' => 'nullable|exists:skpd,id',
        ]);

        $item->update([
            'nama_item' => $request->nama_item,
            'id_kategori_item' => $request->id_kategori_item,
            'definisi_operasional' => $request->definisi_operasional,
            'syarat_ketentuan' => $request->syarat_ketentuan,
            'harga_satuan_min' => $request->harga_satuan_min,
            'harga_satuan_max' => $request->harga_satuan_max,
            'harga_satuan_teks' => $request->harga_satuan_teks,
            'satuan' => $request->satuan,
            'status_perubahan' => $request->status_perubahan ?? $item->status_perubahan,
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
                    'id_skpd_pelaksana' => $request->kewenangan === 'SKPD' ? $request->id_skpd_pelaksana : null,
                    'aktif' => true,
                ]
            );
        }

        return redirect()->route('operator.bappeda.kamus.index')->with('sukses', 'Item Kamus berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $item = ItemKamusUsulan::findOrFail($id);

        // ===== GUARD v17.0: tolak hapus jika tahun CLOSED =====
        $kamusService = app(\App\Services\KamusService::class);
        if (! $kamusService->tahunBisaDiubah($item->tahun_kamus)) {
            return back()->with('error', "Tahun {$item->tahun_kamus} sudah ditutup. Item tidak bisa dihapus.");
        }

        $item->delete();
        return back()->with('sukses', 'Item Kamus berhasil dihapus.');
    }

    public function toggleAktif($id)
    {
        $item = ItemKamusUsulan::findOrFail($id);

        // ===== GUARD v17.0: tolak toggle jika tahun CLOSED =====
        $kamusService = app(\App\Services\KamusService::class);
        if (! $kamusService->tahunBisaDiubah($item->tahun_kamus)) {
            return back()->with('error', "Tahun {$item->tahun_kamus} sudah ditutup. Status item tidak bisa diubah.");
        }

        $item->update(['aktif' => ! $item->aktif]);
        return back()->with('sukses', 'Status item kamus berhasil diubah.');
    }

    public function generateEmbedding(Request $request)
    {
        $tahun = $request->input('tahun', tahun_siklus_aktif());

        try {
            $aiSvc = app(\App\Services\AiMatchingService::class);
            $hasil = $aiSvc->embedSemuaKamus($tahun, true);

            $pesan = "Berhasil memproses " . $hasil['berhasil'] . " dari " . $hasil['total'] . " item kamus.";
            if ($hasil['gagal'] > 0) {
                $pesan .= " (" . $hasil['gagal'] . " gagal)";
            }

            return back()->with('sukses', $pesan);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal memproses AI: ' . $e->getMessage());
        }
    }

    public function export(Request $request)
    {
        $tenantId = auth()->user()->tenant_id ?? 1;
        $tahun = $request->query('tahun', tahun_siklus_aktif());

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

        // ===== GUARD v17.0: tolak import jika tahun CLOSED =====
        $kamusService = app(\App\Services\KamusService::class);
        if (! $kamusService->tahunBisaDiubah((int) $request->tahun_kamus)) {
            return back()->withErrors(['tahun_kamus' => "Tahun {$request->tahun_kamus} sudah ditutup. Tidak bisa import item."])->withInput();
        }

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