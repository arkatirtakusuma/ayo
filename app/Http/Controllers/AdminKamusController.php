<?php

namespace App\Http\Controllers;

use App\Models\ItemKamusUsulan;
use App\Models\KategoriItem;
use Illuminate\Http\Request;

class AdminKamusController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = auth()->user()->tenant_id ?? 1;
        $search = $request->query('q');
        $tahun = $request->query('tahun', 2027);

        $kategoris = KategoriItem::where('tenant_id', $tenantId)
            ->where('tahun_kamus', $tahun)
            ->orderBy('nama_kategori')
            ->get();

        // TAMBAHKAN INI: Untuk dropdown Bidang Urusan di modal
        $bidangUrusans = \App\Models\BidangUrusan::where('tenant_id', $tenantId)->orderBy('nama')->get();

        // Eager load hierarki sampai ke Bidang Urusan
        $query = ItemKamusUsulan::where('tenant_id', $tenantId)
            ->where('tahun_kamus', $tahun)
            ->with([
                'kategori.subKegiatan.kegiatan.program.bidangUrusan',
                'kriteria' // Load kriteria kewenangan
            ])
            ->orderBy('id_kategori_item')
            ->orderBy('urutan_dalam_kategori');

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('nama_item', 'ilike', "%{$search}%")
                  ->orWhere('kode_ayo', 'ilike', "%{$search}%");
            });
        }

        $items = $query->paginate(20)->withQueryString();

        if ($request->ajax()) {
            return view('operator.admin._table-kamus', compact('items'))->render();
        }

        return view('operator.admin.kamus', compact('items', 'kategoris', 'search', 'tahun', 'bidangUrusans'));
    }

    // 1. Method Show (Lihat Detail)
    public function show($id)
    {
        $item = ItemKamusUsulan::with(['kategori', 'kriteria.skpdPelaksana'])->findOrFail($id);
        return view('operator.admin.kamus-show', compact('item'));
    }

    // 2. Method Edit
    public function edit($id)
    {
        $item = ItemKamusUsulan::with('kriteria')->findOrFail($id);
        $tenantId = auth()->user()->tenant_id ?? 1;
        $tahun = $item->tahun_kamus;
        
        $kategoris = KategoriItem::where('tenant_id', $tenantId)->where('tahun_kamus', $tahun)->orderBy('nama_kategori')->get();
        $bidangUrusans = \App\Models\BidangUrusan::where('tenant_id', $tenantId)->orderBy('nama')->get();
        
        return view('operator.admin.kamus-edit', compact('item', 'kategoris', 'bidangUrusans', 'tahun'));
    }

    // 3. Method Update
    public function update(Request $request, $id)
    {
        $item = ItemKamusUsulan::findOrFail($id);
        
        $request->validate([
            'nama_item' => 'required|string|max:255',
            'id_kategori_item' => 'required|exists:kategori_item,id',
            'syarat_ketentuan' => 'nullable|string',
            'kewenangan' => 'nullable|string|in:KELURAHAN,KECAMATAN,SKPD,KOTA',
        ]);

        $item->update([
            'nama_item' => $request->nama_item,
            'id_kategori_item' => $request->id_kategori_item,
            'definisi_operasional' => $request->definisi_operasional,
            'syarat_ketentuan' => $request->syarat_ketentuan,
            'harga_satuan_min' => $request->harga_satuan_min,
            'harga_satuan_max' => $request->harga_satuan_max,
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

    public function store(Request $request)
    {
        $request->validate([
            'tahun_kamus' => 'required|integer',
            'id_kategori_item' => 'required|exists:kategori_item,id',
            'nama_item' => 'required|string|max:255',
            'kewenangan' => 'nullable|string|in:KELURAHAN,KECAMATAN,SKPD,KOTA',
            'id_skpd_pelaksana' => 'nullable|exists:skpd,id',
            'definisi_operasional' => 'nullable|string',
            'syarat_ketentuan' => 'nullable|string',
            'harga_satuan_min' => 'nullable|numeric',
            'harga_satuan_max' => 'nullable|numeric',
            'satuan' => 'nullable|string|max:50',
        ]);

        $tenantId = auth()->user()->tenant_id ?? 1;
        
        // Generate Kode Ayo Otomatis (misal: KAM-2027-001)
        $count = ItemKamusUsulan::where('tenant_id', $tenantId)->where('tahun_kamus', $request->tahun_kamus)->count() + 1;
        $kodeAyo = 'KAM-' . $request->tahun_kamus . '-' . str_pad($count, 3, '0', STR_PAD_LEFT);

        $item = ItemKamusUsulan::create([
            'tenant_id' => $tenantId,
            'tahun_kamus' => $request->tahun_kamus,
            'id_kategori_item' => $request->id_kategori_item,
            'kode_ayo' => $kodeAyo,
            'urutan_dalam_kategori' => $count,
            'nama_item' => $request->nama_item,
            'definisi_operasional' => $request->definisi_operasional,
            'syarat_ketentuan' => $request->syarat_ketentuan,
            'harga_satuan_min' => $request->harga_satuan_min,
            'harga_satuan_max' => $request->harga_satuan_max,
            'satuan' => $request->satuan,
            'status_perubahan' => 'BARU',
            'aktif' => true,
        ]);

        // SIMPAN KEWENANGAN
        if ($request->kewenangan) {
            \App\Models\ItemKriteriaKewenangan::create([
                'tenant_id' => $tenantId,
                'id_item' => $item->id,
                'prioritas' => 1,
                'nama_kriteria' => 'Kewenangan Default Sistem',
                'tipe_evaluasi' => 'MANUAL',
                'kewenangan_hasil' => $request->kewenangan,
                'id_skpd_pelaksana' => $request->id_skpd_pelaksana,
                'is_default' => true,
                'aktif' => true,
            ]);
        }

        return back()->with('sukses', 'Item Kamus berhasil ditambahkan dengan Kode: ' . $kodeAyo);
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