<?php

namespace App\Http\Controllers;

use App\Models\KategoriItem;
use App\Models\VisiMisi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AdminKategoriController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $search = $request->query('q');
        $tahun = tahun_siklus_aktif();

        // Query Kategori dengan hitung jumlah item
        $query = KategoriItem::withCount('items')
            ->with('sasaranSekunder')
            ->where('tenant_id', $tenantId)
            ->where('tahun_kamus', $tahun)
            ->orderByRaw("CASE WHEN kode_kategori ~ '^[0-9]+$' THEN CAST(kode_kategori AS INTEGER) ELSE 999999 END ASC");

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_kategori', 'ilike', "%{$search}%")
                  ->orWhere('kode_kategori', 'ilike', "%{$search}%");
            });
        }

        $kategoris = $query->paginate(20)->withQueryString();

        // Statistik
        $stats = [
            'total_kategori' => KategoriItem::where('tenant_id', $tenantId)->where('tahun_kamus', $tahun)->count(),
            'total_item' => \App\Models\ItemKamusUsulan::where('tenant_id', $tenantId)->where('tahun_kamus', $tahun)->count(),
        ];

        if ($request->ajax()) {
            return view('operator.admin._table-kategori', compact('kategoris'))->render();
        }

        // Ambil data VisiMisi hanya level SASARAN
        $visiMisis = VisiMisi::where('tenant_id', $tenantId)
            ->where('level', 'SASARAN')
            ->with('parent')
            ->orderBy('kode')
            ->get();

        return view('operator.admin.kategori', compact('kategoris', 'visiMisis', 'stats', 'search', 'tahun'));
    }

    public function show($id)
    {
        $tenantId = auth()->user()->tenant_id;

        $kategori = KategoriItem::where('tenant_id', $tenantId)
            ->with(['items' => function ($q) {
                $q->orderByRaw("
                    CASE
                        WHEN kode ~ '^[0-9]+\.[0-9]+$' THEN CAST(SPLIT_PART(kode, '.', 2) AS INTEGER)
                        ELSE 999999
                    END ASC
                ");
            }])
            ->findOrFail($id);

        return view('operator.admin.kategori-show', compact('kategori'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_kategori' => 'required|string|max:255',
            'kode_kategori' => 'nullable|string|max:10',
            'id_visi_misi' => 'nullable|exists:visi_misi,id',
            'sasaran_sekunder_ids' => 'nullable|array',
            'sasaran_sekunder_ids.*' => 'exists:visi_misi,id',
        ]);

        $tenantId = auth()->user()->tenant_id;
        $tahun = $request->input('tahun_kamus', tahun_siklus_aktif());

        // Otomatis ambil periode dari root Visi atas Sasaran yang dipilih (null-safe)
        $periodeMulai = null;
        $periodeAkhir = null;

        if ($request->id_visi_misi) {
            $sasaran = VisiMisi::where('tenant_id', $tenantId)->find($request->id_visi_misi);
            $root = $sasaran?->rootVisi();

            if ($root) {
                $periodeMulai = $root->tahun_mulai;
                $periodeAkhir = $root->tahun_akhir;
            }
        }

        // Logika Kode Kategori (Angka 01, 02, dst)
        $kode = $request->kode_kategori;
        if (empty($kode)) {
            $lastKat = KategoriItem::where('tenant_id', $tenantId)
                ->where('tahun_kamus', $tahun)
                ->orderByRaw('CAST(kode_kategori AS INTEGER) DESC')
                ->first();

            $nextNum = $lastKat ? ((int) $lastKat->kode_kategori + 1) : 1;
            $kode = str_pad((string) $nextNum, 2, '0', STR_PAD_LEFT);
        } else {
            $kode = str_pad((string) $kode, 2, '0', STR_PAD_LEFT);
        }

        $kategori = KategoriItem::create([
            'tenant_id' => $tenantId,
            'tahun_kamus' => $tahun,
            'periode_mulai' => $periodeMulai,
            'periode_akhir' => $periodeAkhir,
            'kode_kategori' => $kode,
            'nama_kategori' => $request->nama_kategori,
            'id_visi_misi' => $request->id_visi_misi,
            'aktif' => true,
        ]);

        // Simpan relasi Many-to-Many
        if ($request->filled('sasaran_sekunder_ids')) {
            $kategori->sasaranSekunder()->sync($request->sasaran_sekunder_ids);
        }

        return back()->with('sukses', 'Kategori berhasil ditambahkan dengan Kode: ' . $kode);
    }

    // FIX: Method update() untuk menangani form Edit
    public function update(Request $request, $id)
    {
        $request->validate([
            'nama_kategori' => 'required|string|max:255',
            'kode_kategori' => 'nullable|string|max:10',
            'id_visi_misi' => 'nullable|exists:visi_misi,id',
            'sasaran_sekunder_ids' => 'nullable|array', // ✅ Validasi baru
            'sasaran_sekunder_ids.*' => 'exists:visi_misi,id',
        ]);

        $kategori = KategoriItem::findOrFail($id);

        $tenantId = auth()->user()->tenant_id;

        $kategori = KategoriItem::where('tenant_id', $tenantId)->findOrFail($id);

        // Default: periode lama
        $periodeMulai = $kategori->periode_mulai;
        $periodeAkhir = $kategori->periode_akhir;

        // Update periode jika id_visi_misi berubah (null-safe)
        if ($request->id_visi_misi && $request->id_visi_misi != $kategori->id_visi_misi) {
            $sasaran = VisiMisi::where('tenant_id', $tenantId)->find($request->id_visi_misi);
            $root = $sasaran?->rootVisi();

            if ($root) {
                $periodeMulai = $root->tahun_mulai;
                $periodeAkhir = $root->tahun_akhir;
            }
        }

        $kategori->update([
            'kode_kategori' => $request->kode_kategori ?? $kategori->kode_kategori,
            'nama_kategori' => $request->nama_kategori,
            'id_visi_misi' => $request->id_visi_misi,
            'periode_mulai' => $periodeMulai,
            'periode_akhir' => $periodeAkhir,
        ]);

        // Sync relasi Many-to-Many (hapus yang tidak dipilih, tambah yang baru)
        $kategori->sasaranSekunder()->sync($request->sasaran_sekunder_ids ?? []);

        return back()->with('sukses', 'Kategori berhasil diperbarui.');
    }

    public function toggleAktif($id)
    {
        $tenantId = auth()->user()->tenant_id;
        $kategori = KategoriItem::where('tenant_id', $tenantId)->findOrFail($id);
        $kategori->update(['aktif' => ! $kategori->aktif]);

        return back()->with('sukses', 'Status kategori berhasil diubah.');
    }

    public function destroy($id)
    {
        $tenantId = auth()->user()->tenant_id;
        $kategori = KategoriItem::where('tenant_id', $tenantId)->findOrFail($id);

        if ($kategori->items()->exists()) {
            return back()->with('error', 'Gagal menghapus. Kategori ini masih digunakan oleh Item Kamus.');
        }

        $kategori->delete();

        return back()->with('sukses', 'Kategori berhasil dihapus.');
    }

    public function export(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahun = $request->query('tahun', tahun_siklus_aktif());

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\KategoriExport($tenantId, $tahun),
            "kategori-kamus-{$tahun}-" . date('Ymd') . ".xlsx"
        );
    }

    public function import(Request $request)
    {
        $request->validate([
            'file_excel' => 'required|mimes:xlsx,xls,csv|max:5120',
            'tahun_kamus' => 'required|integer',
        ]);

        try {
            $tenantId = auth()->user()->tenant_id;
            \Maatwebsite\Excel\Facades\Excel::import(
                new \App\Imports\KategoriImport($tenantId, $request->tahun_kamus),
                $request->file('file_excel')
            );

            return back()->with('sukses', 'Data Kategori berhasil diimport dari Excel.');
        } catch (\Throwable $e) {
            Log::error('Import Kategori Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal import: ' . $e->getMessage());
        }
    }
}