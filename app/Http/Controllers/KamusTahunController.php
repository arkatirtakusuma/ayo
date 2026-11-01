<?php

namespace App\Http\Controllers;

use App\Models\ItemKamusUsulan;
use App\Services\KamusService;
use Illuminate\Http\Request;

class KamusTahunController extends Controller
{
    public function __construct(private KamusService $kamus) {}

    public function index()
    {
        $tahunList = $this->kamus->listTahun();
        return view('operator.bappeda.kamus-tahun.index', compact('tahunList'));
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

            return redirect()
                ->route('operator.bappeda.kamus-tahun.index')
                ->with('sukses', "Berhasil clone {$r['cloned']} item dari {$r['source']} ke {$r['target']} (embedding disalin: {$r['embedded']}). Silakan edit item melalui menu Manajemen Kamus.");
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
                ->with('sukses', "Kamus {$tahun} berhasil dibuka. Warga sekarang bisa submit usulan tahun {$tahun}.");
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
                ->with('sukses', "Kamus {$tahun} berhasil ditutup.");
        } catch (\Throwable $e) {
            return back()->withErrors(['close' => $e->getMessage()]);
        }
    }

    public function timeline(int $id)
    {
        $item = ItemKamusUsulan::with('kategori')->findOrFail($id);
        $versiList = $this->kamus->timeline($item);

        return view('operator.bappeda.kamus-tahun.timeline', compact('item', 'versiList'));
    }
}