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
}