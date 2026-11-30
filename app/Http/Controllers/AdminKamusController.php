<?php

namespace App\Http\Controllers;

use App\Models\ItemKamusUsulan;
use App\Models\KategoriItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
            ->orderByRaw('CAST(kode_kategori AS INTEGER) ASC')
            ->get();

        // 2. Hitung Statistik
        $queryBase = \App\Models\ItemKamusUsulan::where('tenant_id', $tenantId)->where('tahun_kamus', $tahun);
        
        $totalItem = (clone $queryBase)->count();
        $embeddedCount = (clone $queryBase)->where('aktif', true)->whereNotNull('embedding_vector')->count();
        $lastEmbedded = (clone $queryBase)->whereNotNull('embedding_updated_at')->max('embedding_updated_at');

        $stats = [
            'total_item' => $totalItem,
            'total_terpakai' => (clone $queryBase)->whereHas('usulan', fn($q) => $q->where('tahun_siklus', $tahun))->count(),
            'ai_embedded' => $embeddedCount,
            'ai_missing' => $totalItem - $embeddedCount,
            'ai_last_updated' => $lastEmbedded,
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
        ->orderByRaw('CAST(kode_kategori AS INTEGER) ASC')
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
            'keywords' => 'nullable|string', // <-- TAMBAHKAN INI (Tanpa max)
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
            'keywords' => $request->keywords, // <-- TAMBAHKAN INI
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

        // ===== AUTO-EMBED ON SAVE  =====
        try {
            app(\App\Services\AiMatchingService::class)->embedItem($item);
        } catch (\Throwable $e) {
            \Log::warning('Auto-embed gagal saat tambah kamus ID ' . $item->id . ': ' . $e->getMessage());
        }

        return back()->with('sukses', 'Item Kamus berhasil ditambahkan dengan Kode: ' . $kode);
    }

    public function show($id)
    {
        $item = ItemKamusUsulan::with(['kategori', 'kriteria.skpdPelaksana', 'induk'])->findOrFail($id);

        $totalPenggunaan = $item->usulan()->count();
        $penggunaanTahunIni = $item->usulan()->where('tahun_siklus', $item->tahun_kamus)->count();

        // v17.2: semua versi tahun lampau (untuk timeline di Meta)
        $versiLampau = collect();
        if ($item->kode_konsep) {
            $versiLampau = ItemKamusUsulan::withoutGlobalScopes()
                ->where('tenant_id', $item->tenant_id)
                ->where('kode_konsep', $item->kode_konsep)
                ->where('tahun_kamus', '<', $item->tahun_kamus)
                ->orderByDesc('tahun_kamus')   // termuda → terlama
                ->get(['id', 'tahun_kamus', 'nama_item', 'status_perubahan', 'kode']);
        }

        return view('operator.admin.kamus-show', compact('item', 'totalPenggunaan', 'penggunaanTahunIni', 'versiLampau'));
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

        $kategoris = KategoriItem::where('tenant_id', $tenantId)->where('tahun_kamus', $tahun)->orderByRaw('CAST(kode_kategori AS INTEGER) ASC')->get();
        $bidangUrusans = \App\Models\BidangUrusan::where('tenant_id', $tenantId)->orderBy('nama')->get();
        $allSkpd = \App\Models\Skpd::where('tenant_id', $tenantId)->where('aktif', true)->orderBy('nama')->get();

        return view('operator.admin.kamus-edit', compact('item', 'kategoris', 'bidangUrusans', 'tahun', 'allSkpd'));
    }

    public function update(Request $request, $id)
    {
        $item = ItemKamusUsulan::findOrFail($id);

        // Guard CLOSED
        $kamusService = app(\App\Services\KamusService::class);
        if (! $kamusService->tahunBisaDiubah($item->tahun_kamus)) {
            return redirect()
                ->route('operator.bappeda.kamus.index', ['tahun' => $item->tahun_kamus])
                ->with('error', "Tahun {$item->tahun_kamus} sudah ditutup. Item tidak bisa diubah.");
        }

        $request->validate([
            'nama_item' => 'required|string|max:255',
            'keywords' => 'nullable|string', // <-- TAMBAHKAN INI (Tanpa max)
            'id_kategori_item' => 'required|exists:kategori_item,id',
            'syarat_ketentuan' => 'nullable|string',
            'harga_satuan_teks' => 'nullable|string',
            'status_perubahan' => 'nullable|in:TETAP,BERUBAH',
            'kewenangan' => 'nullable|string|in:KELURAHAN,KECAMATAN,SKPD,KOTA',
            'id_skpd_pelaksana' => 'nullable|exists:skpd,id',
            '_diff_confirmed' => 'nullable|in:berubah,tetap',
        ]);

        // ============ PHASE 4: Deteksi material diff ============
        $newStatus = $request->status_perubahan ?? $item->status_perubahan;
        $diffConfirmed = $request->input('_diff_confirmed');

        // Bangun "proposed" item untuk deteksi tanpa save
        $proposed = clone $item;
        $proposed->forceFill([
            'nama_item' => $request->nama_item,
            'keywords' => $request->keywords, // <-- TAMBAHKAN INI
            'definisi_operasional' => $request->definisi_operasional,
            'syarat_ketentuan' => $request->syarat_ketentuan,
            'harga_satuan_min' => $request->harga_satuan_min,
            'harga_satuan_max' => $request->harga_satuan_max,
            'satuan' => $request->satuan,
        ]);

        $parent = $kamusService->findParentItem($item);
        $diffs = $parent ? $kamusService->detectMaterialDiff($proposed, $parent) : [];

        // Blok jika: ada diff + status TETAP + belum di-confirm
        if (! empty($diffs) && $newStatus === 'TETAP' && ! $diffConfirmed) {
            return back()
                ->withInput()
                ->with('_diff_warning', [
                    'item_id' => $item->id,
                    'item_nama' => $item->nama_item,
                    'parent_year' => $parent->tahun_kamus,
                    'parent_nama' => $parent->nama_item,
                    'diffs' => $diffs,
                ]);
        }

        // Apply flag keputusan admin
        if ($diffConfirmed === 'berubah') {
            $newStatus = 'BERUBAH';
        }

        // Bangun auto_diff_warning untuk audit jika admin pilih tetap TETAP
        $autoDiffWarning = null;
        if (! empty($diffs) && $newStatus === 'TETAP' && $diffConfirmed === 'tetap') {
            $autoDiffWarning = json_encode([
                'detected_at' => now()->toIso8601String(),
                'detected_by' => auth()->id(),
                'parent_year' => $parent?->tahun_kamus,
                'parent_id' => $parent?->id,
                'diffs' => array_map(fn ($d) => [
                    'old' => is_string($d['old']) ? strip_tags($d['old']) : $d['old'],
                    'new' => is_string($d['new']) ? strip_tags($d['new']) : $d['new'],
                ], $diffs),
            ], JSON_UNESCAPED_UNICODE);
        }

        // Simpan
        $item->update([
            'nama_item' => $request->nama_item,
            'keywords' => $request->keywords, // <-- TAMBAHKAN INI
            'id_kategori_item' => $request->id_kategori_item,
            'definisi_operasional' => $request->definisi_operasional,
            'syarat_ketentuan' => $request->syarat_ketentuan,
            'harga_satuan_min' => $request->harga_satuan_min,
            'harga_satuan_max' => $request->harga_satuan_max,
            'harga_satuan_teks' => $request->harga_satuan_teks,
            'satuan' => $request->satuan,
            'status_perubahan' => $newStatus,
            'auto_diff_warning' => $autoDiffWarning,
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

        // ===== AUTO-EMBED ON SAVE =====
        try {
            // Panggil service untuk update vektor HANYA item ini
            app(\App\Services\AiMatchingService::class)->embedItem($item);
        } catch (\Throwable $e) {
            // Jika gagal (misal koneksi Gemini putus), data tetap tersimpan
            // tapi beri tahu user via session flash agar mereka bisa embed manual nanti
            \Log::warning('Auto-embed gagal saat update kamus ID ' . $item->id . ': ' . $e->getMessage());
            session()->flash('warning', 'Data berhasil disimpan, namun pembaruan AI gagal. Silakan klik "Generate AI" nanti.');
        }

        return redirect()->route('operator.bappeda.kamus.edit', $item->id)
            ->with('sukses', 'Item Kamus berhasil diperbarui.');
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
        $tahun = (int) $request->input('tahun', tahun_siklus_aktif());

        // ==========================================================
        // ⚠️ PERHATIAN: SAAT INI DI-SET TRUE UNTUK MIGRASI KEYWORDS.
        // Setelah semua item kamus di-embed ulang (cek log sukses),
        // GANTI ke false agar proses berikutnya lebih cepat & hemat kuota.
        // ==========================================================
        $reembed = true;

        try {
            $aiSvc = app(\App\Services\AiMatchingService::class);
            $hasil = $aiSvc->embedSemuaKamus($tahun, $reembed);

            if ($hasil['total'] === 0) {
                return back()->with('sukses', "Semua item kamus untuk tahun {$tahun} sudah memiliki vektor AI. Tidak ada yang perlu diproses.");
            }

            $pesan = "Berhasil memproses " . $hasil['berhasil'] . " dari " . $hasil['total'] . " item kamus.";
            if ($hasil['gagal'] > 0) {
                $pesan .= " (" . $hasil['gagal'] . " masih gagal)";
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

    public function importPreview(Request $request, \App\Services\ImportPreviewService $previewSvc)
    {
        $request->validate([
            'file_excel' => 'required|mimes:xlsx,xls,csv|max:5120',
            'tahun_kamus' => 'required|integer',
        ]);

        $tenantId = auth()->user()->tenant_id ?? 1;
        $tahunKamus = (int) $request->tahun_kamus;

        // Guard CLOSED
        $kamusService = app(\App\Services\KamusService::class);
        if (! $kamusService->tahunBisaDiubah($tahunKamus)) {
            return back()->withErrors(['tahun_kamus' => "Tahun {$tahunKamus} sudah ditutup."])->withInput();
        }

        try {
            // 1. Parse Excel ke array
            $sheets = \Maatwebsite\Excel\Facades\Excel::toArray(
                new \App\Imports\KamusPreviewImport,
                $request->file('file_excel')
            );
            $rows = $sheets[0] ?? [];

            if (empty($rows)) {
                return back()->withErrors(['file_excel' => 'Excel tidak berisi data (sheet pertama kosong).']);
            }

            // 2. Proses setiap row: validasi + deteksi diff
            $items = [];
            $warnings = 0;
            $newItems = 0;

            foreach ($rows as $idx => $row) {
                // Normalisasi & validasi minimal
                $namaItem = trim((string) ($row['nama_item'] ?? ''));
                if ($namaItem === '') {
                    continue; // skip row kosong
                }

                $kodeKonsep = strtoupper(\Illuminate\Support\Str::slug($namaItem, '_')) ?: ('ITEM_' . $idx);

                // Cari item existing (update) atau baru (create)
                $existing = ItemKamusUsulan::where('tenant_id', $tenantId)
                    ->where('tahun_kamus', $tahunKamus)
                    ->where('kode_konsep', $kodeKonsep)
                    ->first();

                // Bangun "proposed" untuk deteksi
                $proposed = new ItemKamusUsulan([
                    'tenant_id' => $tenantId,
                    'tahun_kamus' => $tahunKamus,
                    'nama_item' => $namaItem,
                    'keywords' => $row['keywords'] ?? null, // <-- TAMBAHKAN INI
                    'definisi_operasional' => $row['definisi_operasional'] ?? null,
                    'syarat_ketentuan' => $row['syarat_ketentuan'] ?? null,
                    'harga_satuan_min' => $row['harga_satuan_min'] ?? null,
                    'harga_satuan_max' => $row['harga_satuan_max'] ?? null,
                    'satuan' => $row['satuan'] ?? null,
                    'status_perubahan' => strtoupper((string) ($row['status_perubahan'] ?? 'TETAP')),
                    'kode_konsep' => $kodeKonsep,
                ]);
                $proposed->id = $existing?->id;
                $proposed->id_item_induk = $existing?->id_item_induk ?? null;

                // Cari parent untuk deteksi diff
                $parent = $existing
                    ? $kamusService->findParentItem($existing)
                    : $kamusService->findParentItem($proposed);

                $diffs = $parent ? $kamusService->detectMaterialDiff($proposed, $parent) : [];
                $hasWarning = ! empty($diffs) && $proposed->status_perubahan === 'TETAP';

                if ($hasWarning) {
                    $warnings++;
                }
                if (! $existing) {
                    $newItems++;
                }

                $items[] = [
                    'row_index' => $idx,
                    'kode' => $row['kode'] ?? null,
                    'kode_konsep' => $kodeKonsep,
                    'nama_item' => $namaItem,
                    'kode_kategori' => $row['kode_kategori'] ?? null,
                    'nama_kategori' => $row['nama_kategori'] ?? null,
                    'kewenangan' => $row['kewenangan'] ?? null,
                    'id_skpd_pelaksana' => $row['id_skpd_pelaksana'] ?? null,
                    'data' => [
                        'nama_item' => $namaItem,
                        'keywords' => $row['keywords'] ?? null, // <-- TAMBAHKAN INI
                        'definisi_operasional' => $row['definisi_operasional'] ?? null,
                        'syarat_ketentuan' => $row['syarat_ketentuan'] ?? null,
                        'harga_satuan_min' => $row['harga_satuan_min'] ?? null,
                        'harga_satuan_max' => $row['harga_satuan_max'] ?? null,
                        'harga_satuan_teks' => $row['harga_satuan_teks'] ?? null,
                        'satuan' => $row['satuan'] ?? null,
                        'status_perubahan' => $proposed->status_perubahan,
                    ],
                    'action' => $existing ? 'update' : 'create',
                    'existing_id' => $existing?->id,
                    'parent_id' => $parent?->id,
                    'diff' => $hasWarning ? $diffs : [],
                    'has_warning' => $hasWarning,
                    'resolved_action' => null,
                ];
            }

            if (empty($items)) {
                return back()->withErrors(['file_excel' => 'Tidak ada item valid yang bisa diimport.']);
            }

            // 3. Save ke temp JSON
            $uuid = $previewSvc->save([
                'tenant_id' => $tenantId,
                'tahun_kamus' => $tahunKamus,
                'user_id' => auth()->id(),
                'summary' => [
                    'total' => count($items),
                    'warning' => $warnings,
                    'new_items' => $newItems,
                ],
                'items' => $items,
            ]);

            return redirect()->route('operator.bappeda.kamus.import-preview-show', ['uuid' => $uuid]);

        } catch (\Throwable $e) {
            \Log::error('Import Preview Error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return back()->withErrors(['file_excel' => 'Gagal parse Excel: ' . $e->getMessage()]);
        }
    }

    public function importPreviewShow(string $uuid, \App\Services\ImportPreviewService $previewSvc)
    {
        $data = $previewSvc->load($uuid);

        if (! $data || $data['tenant_id'] !== (auth()->user()->tenant_id ?? 1)) {
            return redirect()->route('operator.bappeda.kamus.index')
                ->with('error', 'Preview import tidak ditemukan atau sudah kedaluwarsa.');
        }

        return view('operator.admin.kamus-import-preview', [
            'uuid' => $uuid,
            'data' => $data,
        ]);
    }

    public function importCommit(Request $request, \App\Services\ImportPreviewService $previewSvc)
    {
        $validated = $request->validate([
            'uuid' => 'required|string',
            'resolve' => 'nullable|array',
            'resolve.*' => 'in:berubah,tetap',
        ]);

        $data = $previewSvc->load($validated['uuid']);

        if (! $data || $data['tenant_id'] !== (auth()->user()->tenant_id ?? 1)) {
            return redirect()->route('operator.bappeda.kamus.index')
                ->with('error', 'Data preview sudah kedaluwarsa. Silakan upload ulang.');
        }

        // Validasi: semua warning harus punya resolusi
        $resolveMap = $validated['resolve'] ?? [];
        $belumResolve = [];
        foreach ($data['items'] as $item) {
            if ($item['has_warning'] && empty($resolveMap[$item['row_index']])) {
                $belumResolve[] = $item['nama_item'];
            }
        }

        if (! empty($belumResolve)) {
            return back()->withErrors([
                'resolve' => 'Masih ada ' . count($belumResolve) . ' warning yang belum dipilih: '
                    . implode(', ', array_slice($belumResolve, 0, 3))
                    . (count($belumResolve) > 3 ? ', ...' : ''),
            ]);
        }

        $tenantId = $data['tenant_id'];
        $tahunKamus = (int) $data['tahun_kamus'];
        $kamusService = app(\App\Services\KamusService::class);

        // Guard CLOSED (defensif)
        if (! $kamusService->tahunBisaDiubah($tahunKamus)) {
            return redirect()->route('operator.bappeda.kamus.index')
                ->with('error', "Tahun {$tahunKamus} sudah ditutup. Import dibatalkan.");
        }

        try {
            DB::beginTransaction();

            $created = 0;
            $updated = 0;

            foreach ($data['items'] as $item) {
                $status = $item['data']['status_perubahan'];
                $autoDiffWarning = null;

                if ($item['has_warning']) {
                    $resolution = $resolveMap[$item['row_index']];
                    if ($resolution === 'berubah') {
                        $status = 'BERUBAH';
                    } elseif ($resolution === 'tetap') {
                        $autoDiffWarning = json_encode([
                            'detected_at' => now()->toIso8601String(),
                            'detected_by' => auth()->id(),
                            'source' => 'import_excel',
                            'parent_id' => $item['parent_id'],
                            'diffs' => array_map(fn ($d) => [
                                'old' => is_string($d['old']) ? strip_tags($d['old']) : $d['old'],
                                'new' => is_string($d['new']) ? strip_tags($d['new']) : $d['new'],
                            ], $item['diff']),
                        ], JSON_UNESCAPED_UNICODE);
                    }
                }

                // ✅ PERBAIKAN TOTAL: Cari Kategori berdasarkan Kode (Prefix), Kode Kategori, atau Nama
                $kategori = null;
                $kodeKategori = trim((string) ($item['kode_kategori'] ?? ''));
                $namaKategori = trim((string) ($item['nama_kategori'] ?? ''));
                
                // Ekstrak prefix dari kode item (misal '01.07' jadi '01')
                $kodeItem = trim((string) ($item['kode'] ?? ''));
                $prefixKode = str_contains($kodeItem, '.') ? explode('.', $kodeItem)[0] : null;

                // 1. Cari berdasarkan Kode Kategori (jika ada)
                if (!empty($kodeKategori)) {
                    $kategori = KategoriItem::where('tenant_id', $tenantId)
                        ->where('tahun_kamus', $tahunKamus)
                        ->where('kode_kategori', $kodeKategori)
                        ->first();
                }

                // 2. Cari berdasarkan Prefix Kode Item (misal '01' dari '01.07')
                if (!$kategori && $prefixKode) {
                    $kategori = KategoriItem::where('tenant_id', $tenantId)
                        ->where('tahun_kamus', $tahunKamus)
                        ->where('kode_kategori', $prefixKode)
                        ->first();
                }

                // 3. Cari berdasarkan Nama Kategori (jika kode tidak ketemu)
                if (!$kategori && !empty($namaKategori)) {
                    $kategori = KategoriItem::where('tenant_id', $tenantId)
                        ->where('tahun_kamus', $tahunKamus)
                        ->where('nama_kategori', 'ilike', $namaKategori) // ilike tidak peka huruf besar/kecil
                        ->first();
                }

                // 4. Jika tetap tidak ketemu, buat baru (HANYA jika ada nama)
                if (!$kategori) {
                    if (!empty($namaKategori)) {
                        $kategori = KategoriItem::create([
                            'tenant_id' => $tenantId,
                            'tahun_kamus' => $tahunKamus,
                            'kode_kategori' => $kodeKategori ?: ($prefixKode ?: '99'),
                            'nama_kategori' => $namaKategori,
                            'aktif' => true,
                        ]);
                    } else {
                        throw new \RuntimeException("Kategori kosong untuk item: {$item['nama_item']}. Pastikan kolom 'nama_kategori' atau 'kode' terisi di Excel.");
                    }
                }

                if ($item['action'] === 'update' && $item['existing_id']) {
                    $existing = ItemKamusUsulan::find($item['existing_id']);
                    if ($existing) {
                        $existing->forceFill([
                            'id_kategori_item' => $kategori->id,
                            'nama_item' => $item['data']['nama_item'],
                            'keywords' => $item['data']['keywords'], // <-- TAMBAHKAN INI
                            'definisi_operasional' => $item['data']['definisi_operasional'],
                            'syarat_ketentuan' => $item['data']['syarat_ketentuan'],
                            'harga_satuan_min' => $item['data']['harga_satuan_min'],
                            'harga_satuan_max' => $item['data']['harga_satuan_max'],
                            'harga_satuan_teks' => $item['data']['harga_satuan_teks'],
                            'satuan' => $item['data']['satuan'],
                            'status_perubahan' => $status,
                            'auto_diff_warning' => $autoDiffWarning,
                        ])->save();
                        $updated++;
                        continue;
                    }
                }

                // Create baru
                $new = ItemKamusUsulan::create([
                    'tenant_id' => $tenantId,
                    'tahun_kamus' => $tahunKamus,
                    'id_kategori_item' => $kategori->id,
                    'kode' => $item['kode'],
                    'kode_konsep' => $item['kode_konsep'],
                    'urutan_dalam_kategori' => 1,
                    'nama_item' => $item['data']['nama_item'],
                    'keywords' => $item['data']['keywords'], // <-- TAMBAHKAN INI
                    'definisi_operasional' => $item['data']['definisi_operasional'],
                    'syarat_ketentuan' => $item['data']['syarat_ketentuan'],
                    'harga_satuan_min' => $item['data']['harga_satuan_min'],
                    'harga_satuan_max' => $item['data']['harga_satuan_max'],
                    'harga_satuan_teks' => $item['data']['harga_satuan_teks'],
                    'satuan' => $item['data']['satuan'],
                    'status_perubahan' => $status,
                    'auto_diff_warning' => $autoDiffWarning,
                    'aktif' => true,
                ]);
                $created++;
            }

            DB::commit();

            // Hapus temp file
            $previewSvc->delete($validated['uuid']);

            return redirect()->route('operator.bappeda.kamus.index', ['tahun' => $tahunKamus])
                ->with('sukses', "Import berhasil: {$created} item baru, {$updated} item diperbarui.");

        } catch (\Throwable $e) {
            DB::rollBack();
            \Log::error('Import Commit Error: ' . $e->getMessage());
            return back()->withErrors(['commit' => 'Gagal import: ' . $e->getMessage()]);
        }
    }
}