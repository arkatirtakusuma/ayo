<?php

namespace App\Http\Controllers;

use App\Models\VisiMisi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VisiMisiController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();
        
        $filterTahun = (int) $request->query('tahun', $tahunAktif);
        
        // ✅ QUERY BARU: Urutkan berdasarkan Hierarki (VISI -> MISI -> TUJUAN -> SASARAN) lalu Kode
        $visiMisis = VisiMisi::with(['parent', 'parents'])
            ->where('tenant_id', $tenantId)
            ->where('tahun_mulai', '<=', $filterTahun)
            ->where('tahun_akhir', '>=', $filterTahun)
            ->orderByRaw("CASE 
                WHEN level = 'VISI' THEN 1 
                WHEN level = 'MISI' THEN 2 
                WHEN level = 'TUJUAN' THEN 3 
                WHEN level = 'SASARAN' THEN 4 
                ELSE 5 
            END ASC")
            ->orderBy('kode', 'asc')
            ->get();
        
        // Urutkan juga untuk dropdown (allParents)
        $allParents = VisiMisi::where('tenant_id', $tenantId)
            ->where('tahun_mulai', '<=', $filterTahun)
            ->where('tahun_akhir', '>=', $filterTahun)
            ->orderByRaw("CASE 
                WHEN level = 'VISI' THEN 1 
                WHEN level = 'MISI' THEN 2 
                WHEN level = 'TUJUAN' THEN 3 
                WHEN level = 'SASARAN' THEN 4 
                ELSE 5 
            END ASC")
            ->orderBy('kode', 'asc')
            ->get();
        
        $periodeTersedia = VisiMisi::where('tenant_id', $tenantId)
            ->select('tahun_mulai', 'tahun_akhir')
            ->distinct()
            ->orderByDesc('tahun_mulai')
            ->get();

        return view('operator.bappeda.visi-misi.index', compact(
            'visiMisis', 'tahunAktif', 'allParents', 'filterTahun', 'periodeTersedia'
        ));
    }

    public function show(VisiMisi $visiMisi)
    {
        $tenantId = auth()->user()->tenant_id;
        
        // Pastikan data milik tenant yang sedang login
        if ($visiMisi->tenant_id !== $tenantId) {
            abort(403, 'Anda tidak berhak mengakses data ini.');
        }

        // Eager load relasi untuk halaman detail
        $visiMisi->load(['parent', 'parents', 'children', 'kategoriItems']);

        return view('operator.bappeda.visi-misi.show', compact('visiMisi'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tahun_mulai' => 'required|integer',
            'tahun_akhir' => 'required|integer|gte:tahun_mulai',
            'parent_ids' => 'nullable|array',
            'parent_ids.*' => 'exists:visi_misi,id',
            'level' => 'required|in:VISI,MISI,TUJUAN,SASARAN',
            'nama' => 'required|string',
            'definisi_operasional' => 'nullable|string',
            'keywords' => 'nullable|string',
        ]);

        // Validasi periode parent
        if (!empty($validated['parent_ids'])) {
            $parents = VisiMisi::whereIn('id', $validated['parent_ids'])->get();
            foreach ($parents as $parent) {
                if ((int)$parent->tahun_mulai !== (int)$validated['tahun_mulai'] || (int)$parent->tahun_akhir !== (int)$validated['tahun_akhir']) {
                    return back()->withErrors([
                        'parent_ids' => "Induk '{$parent->nama}' berada di periode berbeda ({$parent->tahun_mulai}-{$parent->tahun_akhir})."
                    ])->withInput();
                }
            }
        }

        // Generate Kode berdasarkan parent pertama (jika ada)
        $parentUtama = !empty($validated['parent_ids']) ? $validated['parent_ids'][0] : null;
        $validated['kode'] = $this->generateKode(
            $validated['level'], 
            $parentUtama,
            (int) $validated['tahun_mulai'],
            (int) $validated['tahun_akhir']
        );

        DB::transaction(function () use ($validated, $parentUtama) {
            $visiMisi = VisiMisi::create([
                'tenant_id' => auth()->user()->tenant_id,
                'tahun_mulai' => $validated['tahun_mulai'],
                'tahun_akhir' => $validated['tahun_akhir'],
                'level' => $validated['level'],
                'nama' => $validated['nama'],
                'kode' => $validated['kode'],
                'parent_id' => $parentUtama,
                'definisi_operasional' => $validated['definisi_operasional'] ?? null,
                'keywords' => $validated['keywords'] ?? null,
            ]);

            if (!empty($validated['parent_ids'])) {
                $visiMisi->parents()->sync($validated['parent_ids']);
            }
        });

        return back()->with('sukses', 'Data ' . strtoupper($validated['level']) . ' berhasil ditambahkan.');
    }

    public function update(Request $request, VisiMisi $visiMisi)
    {
        $validated = $request->validate([
            'tahun_mulai' => 'required|integer',
            'tahun_akhir' => 'required|integer|gte:tahun_mulai',
            'parent_ids' => 'nullable|array',
            'parent_ids.*' => 'exists:visi_misi,id',
            'level' => 'required|in:VISI,MISI,TUJUAN,SASARAN',
            'nama' => 'required|string',
            'definisi_operasional' => 'nullable|string',
            'keywords' => 'nullable|string',
        ]);

        if (!empty($validated['parent_ids'])) {
            $parents = VisiMisi::whereIn('id', $validated['parent_ids'])->get();
            foreach ($parents as $parent) {
                if ((int)$parent->tahun_mulai !== (int)$validated['tahun_mulai'] || (int)$parent->tahun_akhir !== (int)$validated['tahun_akhir']) {
                    return back()->withErrors([
                        'parent_ids' => "Induk '{$parent->nama}' berada di periode berbeda."
                    ])->withInput();
                }
            }
        }

        $parentUtama = !empty($validated['parent_ids']) ? $validated['parent_ids'][0] : null;

        DB::transaction(function () use ($validated, $visiMisi, $parentUtama) {
            $visiMisi->update([
                'tahun_mulai' => $validated['tahun_mulai'],
                'tahun_akhir' => $validated['tahun_akhir'],
                'level' => $validated['level'],
                'nama' => $validated['nama'],
                'parent_id' => $parentUtama,
                'definisi_operasional' => $validated['definisi_operasional'] ?? null,
                'keywords' => $validated['keywords'] ?? null,
            ]);

            if (!empty($validated['parent_ids'])) {
                $visiMisi->parents()->sync($validated['parent_ids']);
            } else {
                $visiMisi->parents()->detach();
            }
        });

        return back()->with('sukses', 'Data berhasil diperbarui.');
    }

    public function destroy(VisiMisi $visiMisi)
    {
        if ($visiMisi->kategoriItems()->exists()) {
            return back()->with('error', 'Gagal menghapus. Data ini sudah di-tag ke Kategori Item.');
        }

        // Hapus relasi pivot terlebih dahulu (jika tidak pakai cascadeOnDelete)
        $visiMisi->parents()->detach();
        $visiMisi->manyChildren()->detach();

        if ($visiMisi->children()->exists()) {
            return back()->with('error', 'Gagal menghapus. Hapus data turunannya terlebih dahulu.');
        }

        $visiMisi->delete();
        return back()->with('sukses', 'Data berhasil dihapus.');
    }

    private function generateKode($level, $parentId, $tahunMulai, $tahunAkhir)
    {
        $tenantId = auth()->user()->tenant_id;

        if ($level === 'VISI' || !$parentId) {
            $count = VisiMisi::where('tenant_id', $tenantId)
                ->where('level', $level)
                ->where('tahun_mulai', $tahunMulai)
                ->where('tahun_akhir', $tahunAkhir)
                ->whereNull('parent_id')
                ->count();
            return (string) ($count + 1);
        }

        $parent = VisiMisi::findOrFail($parentId);
        
        $count = VisiMisi::where('tenant_id', $tenantId)
            ->where('parent_id', $parentId)
            ->count();
        
        return $parent->kode . '.' . ($count + 1);
    }
}