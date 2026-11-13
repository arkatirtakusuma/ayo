<?php

namespace App\Http\Controllers;

use App\Models\ItemKamusUsulan;
use App\Models\KamusTahun;
use App\Models\KategoriItem;
use Illuminate\Http\Request;

class KamusPublikController extends Controller
{
    public function index(Request $request)
    {
        // 1. Tahun yang punya item aktif
        $tahunTersedia = ItemKamusUsulan::where('aktif', true)
            ->select('tahun_kamus')
            ->distinct()
            ->orderByDesc('tahun_kamus')
            ->pluck('tahun_kamus');

        if ($tahunTersedia->isEmpty()) {
            return view('publik.kamus.index', [
                'tenant'        => app()->bound('tenant') ? app('tenant') : null,
                'tahunTersedia' => $tahunTersedia,
                'tahun'         => tahun_siklus_aktif(),
                'status'        => 'DRAFT',
                'isOpen'        => false,
                'isClosed'      => false,
                'items'         => collect(),
                'kategoris'     => collect(),
                'search'        => null,
                'kategoriId'    => null,
                'empty'         => true,
                'allItems'      => collect(), // <--- TAMBAHKAN BARIS INI
            ]);
        }

        // 2. Default tahun: OPEN -> terbaru -> tahun_siklus_aktif
        $tahunOpen    = KamusTahun::where('status', 'OPEN')->value('tahun_kamus');
        $tahunDefault = $tahunOpen
            ?? $tahunTersedia->first()
            ?? tahun_siklus_aktif();

        // 3. Query param tahun (validasi)
        $tahun = (int) $request->query('tahun', $tahunDefault);
        if (! $tahunTersedia->contains($tahun)) {
            $tahun = $tahunDefault;
        }

        // 4. Status kamus tahun ini
        $kamusTahun = KamusTahun::where('tahun_kamus', $tahun)->first();
        $isOpen     = $kamusTahun?->isOpen() ?? false;
        $isClosed   = $kamusTahun?->isClosed() ?? false;
        $status     = $kamusTahun?->status?->value ?? 'DRAFT';

        // 5. Query items
        $query = ItemKamusUsulan::query()
            ->select(
                'id', 'tahun_kamus', 'id_kategori_item', 'kode', 'kode_konsep',
                'nama_item', 'definisi_operasional', 'harga_satuan_min',
                'harga_satuan_max', 'harga_satuan_teks', 'satuan',
                'status_perubahan', 'aktif'
            )
            ->where('tahun_kamus', $tahun)
            ->where('aktif', true)
            ->with(['kategori:id,nama_kategori,kode_kategori']);

        // Search
        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_item', 'ILIKE', "%{$search}%")
                  ->orWhere('keywords', 'ilike', "%{$search}%")
                  ->orWhere('kode', 'ILIKE', "%{$search}%")
                  ->orWhere('kode_konsep', 'ILIKE', "%{$search}%");
            });
        }

        // Filter kategori
        $kategoriId = $request->query('kategori');
        if (! empty($kategoriId)) {
            $query->where('id_kategori_item', $kategoriId);
        }

        $items = $query->orderBy('kode')->paginate(24)->withQueryString();

        // 6. Kategori untuk filter
        $kategoris = KategoriItem::where('tahun_kamus', $tahun)
            ->where('aktif', true)
            ->orderBy('kode_kategori')
            ->get(['id', 'kode_kategori', 'nama_kategori']);

        // 7. Semua item untuk dropdown searchable
        $allItems = ItemKamusUsulan::where('tahun_kamus', $tahun)
            ->where('aktif', true)
            ->orderBy('kode')
            ->get(['kode', 'nama_item']);

        // 8. Handle AJAX request (untuk filter tanpa reload)
        if ($request->ajax()) {
            return view('publik.kamus._table', compact('items'));
        }

        return view('publik.kamus.index', [
            'tenant'        => app()->bound('tenant') ? app('tenant') : null,
            'tahunTersedia' => $tahunTersedia,
            'tahun'         => $tahun,
            'status'        => $status,
            'isOpen'        => $isOpen,
            'isClosed'      => $isClosed,
            'items'         => $items,
            'kategoris'     => $kategoris,
            'search'        => $search,
            'kategoriId'    => $kategoriId,
            'empty'         => false,
            'allItems'      => $allItems,
        ]);
    }

    public function show(int $item)
    {
        $item = ItemKamusUsulan::with([
            'kategori:id,nama_kategori,kode_kategori,tahun_kamus',
        ])->findOrFail($item);

        if (! $item->aktif) {
            abort(404, 'Item kamus tidak tersedia.');
        }

        $kamusTahun = KamusTahun::where('tahun_kamus', $item->tahun_kamus)->first();

        // Versi lampau via kode_konsep
        $versiLampau = collect();
        if (! empty($item->kode_konsep)) {
            $versiLampau = ItemKamusUsulan::query()
                ->select(
                    'id', 'tahun_kamus', 'kode', 'nama_item', 'status_perubahan',
                    'harga_satuan_min', 'harga_satuan_max', 'satuan'
                )
                ->where('kode_konsep', $item->kode_konsep)
                ->where('tahun_kamus', '<', $item->tahun_kamus)
                ->where('aktif', true)
                ->orderByDesc('tahun_kamus')
                ->get();
        }

        // Item terkait
        $terkait = ItemKamusUsulan::query()
            ->select('id', 'kode', 'nama_item', 'satuan', 'harga_satuan_min', 'harga_satuan_max')
            ->where('tahun_kamus', $item->tahun_kamus)
            ->where('id_kategori_item', $item->id_kategori_item)
            ->where('aktif', true)
            ->where('id', '!=', $item->id)
            ->orderBy('kode')
            ->limit(6)
            ->get();

        return view('publik.kamus.show', [
            'tenant'      => app()->bound('tenant') ? app('tenant') : null,
            'item'        => $item,
            'kamusTahun'  => $kamusTahun,
            'versiLampau' => $versiLampau,
            'terkait'     => $terkait,
        ]);
    }

    public function print(Request $request)
    {
        $tahun = (int) $request->query('tahun', tahun_siklus_aktif());
        $tenant = app()->bound('tenant') ? app('tenant') : null;

        $items = ItemKamusUsulan::with(['kategori', 'kriteria.skpdPelaksana'])
            ->where('tahun_kamus', $tahun)
            ->where('aktif', true)
            ->orderBy('kode')
            ->get();

        $groupedItems = $items->groupBy(function ($item) {
            if ($item->kategori) {
                return $item->kategori->kode_kategori . '. ' . strtoupper($item->kategori->nama_kategori);
            }
            return 'TANPA KATEGORI';
        });

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('publik.kamus.pdf', compact('tenant', 'tahun', 'groupedItems'))
            ->setPaper('f4', 'landscape');

        return $pdf->stream('Kamus_Usulan_Musrenbang_' . $tahun . '.pdf');
    }
}