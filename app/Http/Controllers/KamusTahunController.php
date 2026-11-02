<?php

namespace App\Http\Controllers;

use App\Services\KamusService;
use Illuminate\Http\Request;

class KamusTahunController extends Controller
{
    public function __construct(private KamusService $kamus) {}

    public function index()
    {
        $tahunList = $this->kamus->listTahun();

        // Tahun yang bisa jadi sumber clone (harus punya item)
        $tahunSumberClone = $tahunList->filter(fn ($t) => $t->total_item > 0)->pluck('tahun')->values();

        return view('operator.bappeda.kamus-tahun.index', compact('tahunList', 'tahunSumberClone'));
    }

    public function clone(Request $request)
    {
        $validated = $request->validate([
            'source_year' => 'required|integer|min:2000|max:2100',
            'target_year' => 'required|integer|min:2000|max:2100|different:source_year',
        ]);

        try {
            $r = $this->kamus->clone(
                (int) $validated['source_year'],
                (int) $validated['target_year'],
                $request->user(),
            );

            $msg = "✅ Clone berhasil: {$r['cloned']} item dari {$r['source']} → {$r['target']}. "
                . "Kategori baru: {$r['kategori']}. "
                . "Kriteria kewenangan: {$r['kriteria']}. "
                . "Embedding disalin: {$r['embedded']}. "
                . "Tahun {$r['target']} sekarang berstatus DRAFT — silakan edit item lalu klik Buka.";

            return redirect()
                ->route('operator.bappeda.kamus-tahun.index')
                ->with('sukses', $msg);
        } catch (\Throwable $e) {
            return back()->withErrors(['clone' => $e->getMessage()])->withInput();
        }
    }

    public function open(Request $request, int $tahun)
    {
        try {
            $this->kamus->open($tahun, $request->user());
            return redirect()
                ->route('operator.bappeda.kamus-tahun.index')
                ->with('sukses', "Kamus {$tahun} berhasil dibuka. Warga sekarang bisa submit usulan untuk tahun {$tahun}.");
        } catch (\Throwable $e) {
            return back()->withErrors(['open' => $e->getMessage()]);
        }
    }

    public function close(Request $request, int $tahun)
    {
        try {
            $this->kamus->close($tahun, $request->user());
            return redirect()
                ->route('operator.bappeda.kamus-tahun.index')
                ->with('sukses', "Kamus {$tahun} berhasil ditutup. Warga tidak bisa submit usulan baru untuk tahun ini.");
        } catch (\Throwable $e) {
            return back()->withErrors(['close' => $e->getMessage()]);
        }
    }

    public function timeline(int $id)
    {
        $item = \App\Models\ItemKamusUsulan::with('kategori')->findOrFail($id);
        $versiList = $this->kamus->timeline($item);

        return view('operator.bappeda.kamus-tahun.timeline', compact('item', 'versiList'));
    }
}