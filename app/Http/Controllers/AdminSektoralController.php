<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SektoralOpd;
use App\Models\SektoralDataset;
use App\Models\SektoralSyncLog;
use App\Models\SektoralNilai;
use App\Models\SektoralIndikator;
use App\Models\KategoriItem;
use App\Models\SektoralKategoriMapping;
use App\Jobs\SyncSatuDataJob;
use App\Services\SatuDataService;
use Illuminate\Support\Facades\Cache;

class AdminSektoralController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;

        $allOpds = SektoralOpd::where('tenant_id', $tenantId)->orderBy('nama')->get(['id', 'nama']);
        $query = SektoralOpd::where('tenant_id', $tenantId)->withCount('datasets');

        if ($request->filled('search')) {
            $query->where('nama', 'ilike', '%' . $request->search . '%');
        }
        if ($request->filled('status') && in_array($request->status, ['prioritas', 'non-prioritas'])) {
            $query->where('is_prioritas', $request->status === 'prioritas');
        }

        $opds = $query->orderBy('nama')->paginate(20)->withQueryString();

        // JIKA REQUEST ADALAH AJAX, KEMBALIKAN HANYA TABELNYA SAJA
        if ($request->ajax()) {
            return response()->view('operator.bappeda.master.sektoral._table', compact('opds'))->header('X-TomSelect-Reinit', 'false');
        }

        $totalOpd = SektoralOpd::where('tenant_id', $tenantId)->count();
        $totalPrioritas = SektoralOpd::where('tenant_id', $tenantId)->where('is_prioritas', true)->count();
        $lastSync = SektoralSyncLog::where('tenant_id', $tenantId)->where('status', 'SUCCESS')->latest()->first();
        $lastSyncTime = $lastSync ? $lastSync->created_at->format('d M Y, H:i') : 'Belum pernah';

        // BATCH 3: Statistik dataset tenant
        $totalDatasets = SektoralDataset::where('tenant_id', $tenantId)->count();
        $totalLokal = SektoralDataset::where('tenant_id', $tenantId)->where('sumber', 'LOKAL')->count();
        $totalApi = $totalDatasets - $totalLokal;

        $cacheKey = "sync_progress_{$tenantId}";
        $progress = Cache::get($cacheKey, [
            'status' => 'IDLE', 'percentage' => 0, 'message' => 'Siap disinkronisasi.'
        ]);

        return view('operator.bappeda.master.sektoral.index', compact(
            'opds', 'allOpds', 'progress', 'totalOpd', 'totalPrioritas', 'lastSyncTime',
            'totalDatasets', 'totalApi', 'totalLokal', 'lastSync'
        ));
    }

    public function tarikOpd(SatuDataService $service)
    {
        $tenantId = auth()->user()->tenant_id;
        $res = $service->getProdusenData();
        
        if (empty($res)) {
            return back()->with('error', 'Gagal mengambil data OPD dari API Satu Data.');
        }

        $listOpd = $res['data'] ?? $res;
        $count = 0;

        foreach ($listOpd as $opd) {
            SektoralOpd::updateOrCreate(
                ['tenant_id' => $tenantId, 'id_api_satudata' => $opd['id']],
                ['nama' => $opd['nama']]
            );
            $count++;
        }

        // ✅ KUNCI PERBAIKAN: Hapus status progress lama
        // agar kartu "Sinkronisasi Berhasil" dari sync sebelumnya tidak salah muncul.
        // Operasi ini (tarik OPD) bukan dataset sync, jadi kartunya tidak relevan.
        Cache::forget("sync_progress_{$tenantId}");

        return back()->with('sukses', "Berhasil menarik {$count} OPD dari Satu Data Jogja.");
    }

    public function syncOpd(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $opdId = $request->input('opd_id', 'all');
        $cacheKey = "sync_progress_{$tenantId}";
        
        $current = Cache::get($cacheKey);
        if ($current && $current['status'] === 'RUNNING') {
            return back()->with('error', 'Sinkronisasi lain sedang berjalan.');
        }

        Cache::put($cacheKey, ['status' => 'RUNNING', 'percentage' => 0, 'message' => 'Memulai antrean...'], now()->addHours(2));
        
        SyncSatuDataJob::dispatch($opdId);

        return back()
            ->with('sukses', 'Sinkronisasi dimulai di latar belakang. Proses berjalan, jangan menutup halaman ini.')
            ->with('alert_title', 'Sinkronisasi Dimulai');
    }

    public function runWorker()
    {
        // Matikan batas waktu eksekusi PHP
        set_time_limit(0);

        // Jalankan antrean dengan timeout & memory yang cukup besar
        \Illuminate\Support\Facades\Artisan::call('queue:work', [
            '--stop-when-empty' => true,
            '--tries' => 1,
            '--timeout' => 3600,   // ← KUNCI PERBAIKAN: 1 jam, bukan 60 detik
            '--memory' => 1024,    // ← 1024 MB untuk jaga-jaga
            '--quiet' => true
        ]);

        return response()->json(['status' => 'done']);
    }

    public function batalkanSync()
    {
        $tenantId = auth()->user()->tenant_id;
        $cacheKey = "sync_progress_{$tenantId}";
        
        $current = Cache::get($cacheKey);
        if ($current && $current['status'] === 'RUNNING') {
            // ✅ Pesan cache yang lebih informatif (dengan timestamp) 
            // agar bisa ditampilkan persisten di card CANCELLED
            Cache::put($cacheKey, [
                'status' => 'CANCELLED',
                'percentage' => $current['percentage'] ?? 0,
                'message' => 'Sinkronisasi dibatalkan oleh pengguna pukul ' . now()->format('H:i') . ' WIB.'
            ], now()->addHours(2));
            
            return back()->with('sukses', 'Permintaan pembatalan diterima. Worker akan berhenti di dataset berikutnya.');
        }

        return back()->with('error', 'Tidak ada sinkronisasi yang berjalan.');
    }

    public function dismissProgress()
    {
        $tenantId = auth()->user()->tenant_id;
        Cache::forget("sync_progress_{$tenantId}");
        return response()->json(['status' => 'ok']);
    }

    public function checkProgress()
    {
        $tenantId = auth()->user()->tenant_id;
        $progress = Cache::get("sync_progress_{$tenantId}", ['status' => 'IDLE', 'percentage' => 0, 'message' => 'Idle']);
        return response()->json($progress);
    }

    public function togglePrioritas($id)
    {
        $opd = SektoralOpd::where('tenant_id', auth()->user()->tenant_id)->findOrFail($id);
        $opd->update(['is_prioritas' => ! $opd->is_prioritas]);

        // Jika request via AJAX, kembalikan JSON agar UI bisa diupdate tanpa reload
        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_prioritas' => $opd->is_prioritas
            ]);
        }

        return back()->with('sukses', 'Status prioritas OPD berhasil diubah.');
    }

    public function log()
    {
        $logs = SektoralSyncLog::where('tenant_id', auth()->user()->tenant_id)
            ->orderByDesc('created_at')->paginate(20);
        return view('operator.bappeda.master.sektoral.log', compact('logs'));
    }

    // --- FITUR BARU: DAFTAR DATASET PER OPD ---
    public function datasets(Request $request, $opdId)
    {
        $tenantId = auth()->user()->tenant_id;
        $opd = SektoralOpd::where('tenant_id', $tenantId)->findOrFail($opdId);
        
        // Query dasar untuk dataset milik OPD ini
        $query = SektoralDataset::where('tenant_id', $tenantId)->where('sektoral_opd_id', $opd->id);

        // Filter Nama Dataset
        if ($request->filled('search')) {
            $query->where('nama', 'ilike', '%' . $request->search . '%');
        }

        // Filter Status Data (Ada / Kosong)
        if ($request->filled('status')) {
            if ($request->status === 'ada') {
                $query->has('nilais'); // Dataset yang punya nilai
            } elseif ($request->status === 'kosong') {
                $query->doesntHave('nilais'); // Dataset yang tidak punya nilai
            }
        }

        // withCount('nilais') untuk menghitung jumlah baris data di tabel
        $datasets = $query->withCount('nilais')->orderBy('nama')->paginate(20)->withQueryString();

        // Ambil semua nama dataset untuk opsi Tom Select
        $allDatasets = SektoralDataset::where('tenant_id', $tenantId)
            ->where('sektoral_opd_id', $opd->id)
            ->orderBy('nama')->get(['id', 'nama']);

        // Jika request AJAX, kembalikan partial view tabel saja
        if ($request->ajax()) {
            return response()->view('operator.bappeda.master.sektoral._datasets-table', compact('datasets', 'opd'));
        }

        return view('operator.bappeda.master.sektoral.datasets', compact('opd', 'datasets', 'allDatasets'));
    }

    // --- FITUR BARU: DATASET LOKAL (Lintas OPD) ---
    public function datasetLokal(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;

        $query = SektoralDataset::where('tenant_id', $tenantId)->where('sumber', 'LOKAL');

        if ($request->filled('search')) {
            $query->where('nama', 'ilike', '%' . $request->search . '%');
        }

        $datasets = $query->withCount('nilais')->orderBy('nama')->paginate(20)->withQueryString();

        $allDatasets = SektoralDataset::where('tenant_id', $tenantId)
            ->where('sumber', 'LOKAL')
            ->orderBy('nama')->get(['id', 'nama']);

        if ($request->ajax()) {
            return response()->view('operator.bappeda.master.sektoral._dataset-lokal-table', compact('datasets'))
                ->header('X-TomSelect-Reinit', 'false');
        }

        return view('operator.bappeda.master.sektoral.dataset-lokal', compact('datasets', 'allDatasets'));
    }

    public function simpanDatasetLokal(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;

        $validated = $request->validate([
            'id' => 'nullable|integer',
            'nama' => 'required|string|max:500',
            'satuan' => 'nullable|string|max:255',
            'definisi' => 'nullable|string|max:1000',
            'sumber_keterangan_default' => 'nullable|string|max:255',
            'konsep' => 'nullable|string',
            'interpretasi' => 'nullable|string',
        ]);

        $payload = [
            'nama' => $validated['nama'],
            'satuan' => $validated['satuan'] ?? null,
            'definisi' => $validated['definisi'] ?? null,
            'sumber_keterangan_default' => $validated['sumber_keterangan_default'] ?? null,
            'konsep' => $validated['konsep'] ?? null,
            'interpretasi' => $validated['interpretasi'] ?? null,
        ];

        if ($request->filled('id')) {
            // Mode EDIT: hanya boleh untuk dataset LOKAL
            $dataset = SektoralDataset::where('tenant_id', $tenantId)
                ->where('sumber', 'LOKAL')
                ->findOrFail($validated['id']);
            $dataset->update($payload);
            return back()->with('sukses', 'Dataset lokal berhasil diperbarui.');
        }

        // Mode CREATE
        SektoralDataset::create(array_merge($payload, [
            'tenant_id' => $tenantId,
            'sektoral_opd_id' => null,
            'satudata_dataset_id' => null,
            'id_api_satudata' => null,
            'sumber' => 'LOKAL',
        ]));

        return back()->with('sukses', 'Dataset lokal berhasil dibuat.');
    }

    public function hapusDatasetLokal($id)
    {
        $tenantId = auth()->user()->tenant_id;

        $dataset = SektoralDataset::where('tenant_id', $tenantId)
            ->where('sumber', 'LOKAL')
            ->withCount(['nilais', 'indikators', 'mappings'])
            ->findOrFail($id);

        if ($dataset->nilais_count > 0 || $dataset->indikators_count > 0 || $dataset->mappings_count > 0) {
            return back()->with('error', 'Dataset tidak bisa dihapus karena masih memiliki data nilai, indikator, atau pemetaan terkait. Hapus data tersebut terlebih dahulu.');
        }

        $nama = $dataset->nama;
        $dataset->delete();

        return back()->with('sukses', "Dataset lokal '{$nama}' berhasil dihapus.");
    }

    // --- FITUR BARU: DETAIL DATASET ---
    public function datasetDetail($dataset_id)
    {
        $tenantId = auth()->user()->tenant_id;
        $dataset = SektoralDataset::where('tenant_id', $tenantId)
            ->with([
                // Urutkan nilai: Tahun Terbaru (DESC), lalu Kategori (ASC). 
                // Null kategori (data API biasa) diletakkan paling atas atau bawah sesuai selera, 
                // di sini kita taruh yang ada kategorinya dulu.
                'nilais' => fn($q) => $q->orderByDesc('tahun')->orderBy('kategori'),
                'indikators' => fn($q) => $q->orderByDesc('tahun')->orderBy('id_wilayah'),
                'indikators.wilayah',
            ])
            ->findOrFail($dataset_id);

        // ... sisa kode di bawahnya biarkan sama ...
        $years = $dataset->nilais->pluck('tahun')->unique()->sortDesc()->values()->toArray(); // Untuk chart, urutkan dari terlama ke terbaru
        $values = $dataset->nilais->pluck('nilai')->toArray();

        $kecamatans = \App\Models\Wilayah::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('level', 'KECAMATAN')
            ->orderBy('nama')
            ->get(['id', 'nama']);

        $kategoris = $dataset->nilais->pluck('kategori')->filter()->unique()->values()->toArray();
        
        $isLokal = $dataset->sumber === 'LOKAL';

        return view('operator.bappeda.master.sektoral.dataset-detail', compact(
            'dataset', 'years', 'values', 'kecamatans', 'isLokal', 'kategoris'
        ));
    }

    // --- FASE 11: INPUT DATA MANUAL ---

    public function simpanNilaiManual(Request $request, $dataset_id)
    {
        $tenantId = auth()->user()->tenant_id;
        $dataset = SektoralDataset::where('tenant_id', $tenantId)->findOrFail($dataset_id);

        $validated = $request->validate([
            'id' => 'nullable|integer',
            'tahun' => 'required|integer|min:1900|max:2100',
            'kategori' => 'nullable|string|max:255',
            'nilai' => 'required|numeric',
            'sumber_keterangan' => 'nullable|string|max:255',
        ]);

        $kategori = $validated['kategori'] ?? null;

        // MODE EDIT
        if ($request->filled('id')) {
            $nilai = SektoralNilai::where('sektoral_dataset_id', $dataset->id)
                ->where('sumber_data', 'MANUAL')
                ->findOrFail($validated['id']);
            $nilai->update([
                'nilai' => $validated['nilai'],
                'kategori' => $kategori,
                'sumber_keterangan' => $validated['sumber_keterangan'] ?? null,
            ]);
            return back()->with('sukses', 'Data nilai manual berhasil diperbarui.');
        }

        // MODE CREATE: cek duplikat MANUAL (berdasarkan tahun DAN kategori)
        $existingManual = SektoralNilai::where('sektoral_dataset_id', $dataset->id)
            ->where('tahun', $validated['tahun'])
            ->where('kategori', $kategori)
            ->whereNull('id_wilayah')
            ->where('sumber_data', 'MANUAL')
            ->whereNull('di_override_at')
            ->first();

        if ($existingManual) {
            $katTeks = $kategori ? " kategori '{$kategori}'" : "";
            return back()->with('error', "Data nilai manual untuk tahun {$validated['tahun']}{$katTeks} sudah ada. Gunakan tombol Edit.");
        }

        // Manual Override: sembunyikan baris API yang sesuai (tahun DAN kategori yang sama)
        SektoralNilai::where('sektoral_dataset_id', $dataset->id)
            ->where('tahun', $validated['tahun'])
            ->where('kategori', $kategori)
            ->whereNull('id_wilayah')
            ->where('sumber_data', 'API')
            ->whereNull('di_override_at')
            ->update(['di_override_at' => now()]);

        SektoralNilai::create([
            'sektoral_dataset_id' => $dataset->id,
            'tahun' => $validated['tahun'],
            'kategori' => $kategori,
            'nilai' => $validated['nilai'],
            'id_wilayah' => null,
            'sumber_data' => 'MANUAL',
            'sumber_keterangan' => $validated['sumber_keterangan'] ?? null,
        ]);

        return back()->with('sukses', 'Data nilai manual berhasil ditambahkan.');
    }

    public function simpanIndikatorManual(Request $request, $dataset_id)
    {
        $tenantId = auth()->user()->tenant_id;
        $dataset = SektoralDataset::where('tenant_id', $tenantId)->findOrFail($dataset_id);

        $validated = $request->validate([
            'id' => 'nullable|integer',
            'tahun' => 'required|integer|min:1900|max:2100',
            'nilai' => 'required|numeric',
            'id_wilayah' => 'required|exists:wilayah,id',
            'sumber_keterangan' => 'nullable|string|max:255',
        ]);

        // MODE EDIT: hanya baris MANUAL yang boleh diedit.
        if ($request->filled('id')) {
            $ind = SektoralIndikator::where('sektoral_dataset_id', $dataset->id)
                ->where('sumber_data', 'MANUAL')
                ->findOrFail($validated['id']);
            $ind->update([
                'nilai' => $validated['nilai'],
                'sumber_keterangan' => $validated['sumber_keterangan'] ?? null,
            ]);
            return back()->with('sukses', 'Data indikator manual berhasil diperbarui.');
        }

        // MODE CREATE: cek duplikat MANUAL dulu.
        $existingManual = SektoralIndikator::where('sektoral_dataset_id', $dataset->id)
            ->where('tahun', $validated['tahun'])
            ->where('id_wilayah', $validated['id_wilayah'])
            ->where('sumber_data', 'MANUAL')
            ->whereNull('di_override_at')
            ->first();

        if ($existingManual) {
            return back()->with('error', "Data manual untuk tahun {$validated['tahun']} & kecamatan tersebut sudah ada. Gunakan tombol Edit.");
        }

        // Manual Override: sembunyikan baris API (soft-hide).
        SektoralIndikator::where('sektoral_dataset_id', $dataset->id)
            ->where('tahun', $validated['tahun'])
            ->where('id_wilayah', $validated['id_wilayah'])
            ->where('sumber_data', 'API')
            ->whereNull('di_override_at')
            ->update(['di_override_at' => now()]);

        SektoralIndikator::create([
            'sektoral_dataset_id' => $dataset->id,
            'nama' => $dataset->nama,
            'id_wilayah' => $validated['id_wilayah'],
            'tahun' => $validated['tahun'],
            'nilai' => $validated['nilai'],
            'sumber_data' => 'MANUAL',
            'sumber_keterangan' => $validated['sumber_keterangan'] ?? null,
        ]);

        return back()->with('sukses', 'Data indikator manual berhasil ditambahkan.');
    }

    public function hapusDataManual($dataset_id, $tipe, $id)
    {
        $tenantId = auth()->user()->tenant_id;
        $dataset = SektoralDataset::where('tenant_id', $tenantId)->findOrFail($dataset_id);

        if ($tipe === 'nilai') {
            $row = SektoralNilai::where('sektoral_dataset_id', $dataset->id)
                ->where('sumber_data', 'MANUAL')
                ->findOrFail($id);

            $tahun = $row->tahun;
            $kategori = $row->kategori;
            $idWilayah = $row->id_wilayah;
            $row->delete();

            // Restore baris API yang tadinya di-override manual
            $restore = SektoralNilai::where('sektoral_dataset_id', $dataset->id)
                ->where('tahun', $tahun)
                ->where('kategori', $kategori)
                ->where('sumber_data', 'API')
                ->whereNotNull('di_override_at');

            if ($idWilayah === null) {
                $restore->whereNull('id_wilayah');
            } else {
                $restore->where('id_wilayah', $idWilayah);
            }

            $restore->update(['di_override_at' => null]);

            $katTeks = $kategori ? " kategori '{$kategori}'" : "";
            return back()->with('sukses', "Data nilai manual tahun {$tahun}{$katTeks} berhasil dihapus. Data API (jika ada) telah dikembalikan.");
        }

        if ($tipe === 'indikator') {
            $row = SektoralIndikator::where('sektoral_dataset_id', $dataset->id)
                ->where('sumber_data', 'MANUAL')
                ->findOrFail($id);

            $tahun = $row->tahun;
            $idWilayah = $row->id_wilayah;
            $row->delete();

            // Restore baris API yang tadinya di-override manual (jika ada).
            $restore = SektoralIndikator::where('sektoral_dataset_id', $dataset->id)
                ->where('tahun', $tahun)
                ->where('id_wilayah', $idWilayah)
                ->where('sumber_data', 'API')
                ->whereNotNull('di_override_at');

            $restore->update(['di_override_at' => null]);

            return back()->with('sukses', "Data indikator manual tahun {$tahun} berhasil dihapus. Data API (jika ada) telah dikembalikan.");
        }

        return back()->with('error', 'Tipe data tidak valid.');
    }

    // --- SYNC PER DATASET ---
    public function syncDataset($dataset_id)
    {
        $tenantId = auth()->user()->tenant_id;
        $dataset = SektoralDataset::where('tenant_id', $tenantId)->findOrFail($dataset_id);

        if ($dataset->sumber === 'LOKAL' || !$dataset->id_api_satudata) {
            return back()->with('error', 'Dataset Lokal tidak bisa di-sync dari API. Hanya dataset API yang bisa di-sync.');
        }

        \App\Jobs\SyncSingleDatasetJob::dispatch($dataset->id);

        return back()->with([
            'sukses' => "Sync dataset '{$dataset->nama}' sedang diproses. Jangan tutup halaman ini.",
            'alert_title' => 'Sinkronisasi Dimulai',
            'trigger_worker' => true,
        ]);
    }

    // --- FASE 11.5C: EDIT METADATA ---
    public function editMetadata(Request $request, $dataset_id)
    {
        $tenantId = auth()->user()->tenant_id;
        $dataset = SektoralDataset::where('tenant_id', $tenantId)->findOrFail($dataset_id);

        $rules = [
            'satuan' => 'nullable|string|max:255',
            'definisi' => 'nullable|string|max:1000',
            'sumber_keterangan_default' => 'nullable|string|max:255',
            'konsep' => 'nullable|string',
            'interpretasi' => 'nullable|string',
        ];

        // Nama hanya bisa diedit untuk dataset LOKAL. Untuk API, nama datang dari server.
        if ($dataset->sumber === 'LOKAL') {
            $rules['nama'] = 'required|string|max:500';
        }

        $validated = $request->validate($rules);
        $dataset->update($validated);

        return back()->with('sukses', 'Metadata dataset berhasil diperbarui.');
    }

    // --- FITUR PEMETAAN MANUAL ---
    public function mapping(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        
        $tahunKamus = $request->input('tahun_kamus', function_exists('tahun_siklus_aktif') ? tahun_siklus_aktif() : date('Y'));

        // 1. Query Kategori dengan Filter Pencarian
        $query = KategoriItem::where('tenant_id', $tenantId)
            ->where('tahun_kamus', $tahunKamus)
            ->where('aktif', true);

        if ($request->filled('search')) {
            $query->where('nama_kategori', 'ilike', '%' . $request->search . '%');
        }

        // Ubah urutan menjadi berdasarkan ID (ASC) agar konsisten dengan input data
        $kategoris = $query->orderBy('id', 'asc')->paginate(20)->withQueryString();
        
        // 2. Ambil Data Mapping untuk Kategori di halaman ini
        $kategoriIds = $kategoris->pluck('id');
        $mappings = SektoralKategoriMapping::where('tenant_id', $tenantId)
            ->where('tahun_kamus', $tahunKamus)
            ->whereIn('id_kategori_item', $kategoriIds)
            ->with('dataset')
            ->get()
            ->groupBy('id_kategori_item');

        // 3. Ambil SEMUA kategori untuk opsi Tom Select di Filter
        $allKategoris = KategoriItem::where('tenant_id', $tenantId)
            ->where('tahun_kamus', $tahunKamus)
            ->where('aktif', true)
            ->orderBy('nama_kategori')
            ->get(['id', 'nama_kategori']);

        // 4. Ambil dataset untuk pilihan di Modal
        $datasets = SektoralDataset::where('tenant_id', $tenantId)->orderBy('nama')->get(['id', 'nama', 'sumber']);

        // 5. Daftar tahun untuk filter
        $tahunList = KategoriItem::where('tenant_id', $tenantId)->distinct()->orderBy('tahun_kamus', 'desc')->pluck('tahun_kamus');

        // JIKA REQUEST AJAX, KEMBALIKAN HANYA TABELNYA
        if ($request->ajax()) {
            return response()->view('operator.bappeda.master.sektoral._mapping-table', compact('kategoris', 'mappings'))->header('X-TomSelect-Reinit', 'false');
        }

        return view('operator.bappeda.master.sektoral.mapping', compact('kategoris', 'mappings', 'datasets', 'tahunKamus', 'tahunList', 'allKategoris'));
    }

    public function simpanMapping(Request $request)
    {
        $request->validate([
            'id_kategori_item' => 'required|exists:kategori_item,id',
            'tahun_kamus' => 'required|integer',
            'sektoral_dataset_id' => 'required|exists:sektoral_dataset,id',
            'relevansi' => 'required|integer|min:0|max:100',
            'catatan' => 'nullable|string'
        ]);

        SektoralKategoriMapping::updateOrCreate(
            [
                'tenant_id' => auth()->user()->tenant_id,
                'tahun_kamus' => $request->tahun_kamus,
                'id_kategori_item' => $request->id_kategori_item,
                'sektoral_dataset_id' => $request->sektoral_dataset_id,
            ],
            [
                'relevansi' => $request->relevansi,
                'catatan' => $request->catatan,
                'dibuat_oleh' => auth()->id(),
            ]
        );

        return back()->with('sukses', 'Pemetaan dataset berhasil disimpan.');
    }

    public function hapusMapping($id)
    {
        $mapping = SektoralKategoriMapping::where('tenant_id', auth()->user()->tenant_id)->findOrFail($id);

        // Capture data sebelum delete (untuk lookup suggestion)
        $tenantId = $mapping->tenant_id;
        $tahunKamus = $mapping->tahun_kamus;
        $idKategoriItem = $mapping->id_kategori_item;
        $sektoralDatasetId = $mapping->sektoral_dataset_id;

        $mapping->delete();

        // ✅ TAHAP 5A: Reset suggestion APPROVED → PENDING untuk pair ini
        $suggestion = \App\Models\SektoralKategoriSuggestion::where('tenant_id', $tenantId)
            ->where('tahun_kamus', $tahunKamus)
            ->where('id_kategori_item', $idKategoriItem)
            ->where('sektoral_dataset_id', $sektoralDatasetId)
            ->where('status_approval', 'APPROVED')
            ->first();

        $resetSuggestion = false;
        if ($suggestion) {
            $suggestion->update([
                'status_approval' => 'PENDING',
                'reviewed_at' => null,
                'reviewed_by' => null,
            ]);
            $resetSuggestion = true;
        }

        $message = 'Pemetaan dataset berhasil dihapus.';
        if ($resetSuggestion) {
            $message .= ' Suggestion AI untuk pair ini dikembalikan ke status PENDING (Perlu Review).';
        }

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return back()->with('sukses', $message);
    }

    public function updateMapping(Request $request, $id)
    {
        $mapping = SektoralKategoriMapping::where('tenant_id', auth()->user()->tenant_id)->findOrFail($id);

        $validated = $request->validate([
            'relevansi' => 'required|integer|min:0|max:100',
            'catatan' => 'nullable|string|max:1000',
        ]);

        $mapping->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Pemetaan dataset berhasil diperbarui.',
                'data' => [
                    'id' => $mapping->id,
                    'relevansi' => $mapping->relevansi,
                    'catatan' => $mapping->catatan,
                ]
            ]);
        }

        return back()->with('sukses', 'Pemetaan dataset berhasil diperbarui.');
    }

    // =========================================================================
    // FASE 14: INTEGRASI BPS
    // =========================================================================

    public function bpsIndex(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $tenant = \App\Models\Tenant::find($tenantId);
        $domainCode = $tenant->bps_domain_code;

        if (!$domainCode) {
            return back()->with('error', 'Kode domain BPS untuk tenant ini belum diatur. Hubungi Super Admin.');
        }

        $query = \App\Models\BpsDatasetMapping::where('tenant_id', $tenantId)->with('dataset');

        if ($request->filled('search')) {
            $query->where('table_title', 'ilike', '%' . $request->search . '%');
        }

        $mappings = $query->orderByDesc('created_at')->paginate(20)->withQueryString();

        // AMBIL DAFTAR ID TABEL YANG SUDAH DIPILIH
        $selectedTableIds = \App\Models\BpsDatasetMapping::where('tenant_id', $tenantId)
            ->pluck('table_id')
            ->map(fn($id) => (string) $id) // Pastikan string agar cocok dengan JS
            ->toArray();

        if ($request->ajax()) {
            return response()->view('operator.bappeda.master.sektoral._bps-table', compact('mappings'))
                ->header('X-TomSelect-Reinit', 'false');
        }

        return view('operator.bappeda.master.sektoral.bps', compact('mappings', 'domainCode', 'selectedTableIds'));
    }

    /**
     * Endpoint AJAX: Kembalikan daftar semua tabel statis BPS untuk domain tenant.
     */
    public function bpsAvailableTables(\App\Services\BpsApiService $service)
    {
        $tenant = \App\Models\Tenant::find(auth()->user()->tenant_id);
        if (!$tenant->bps_domain_code) {
            return response()->json(['error' => 'Kode domain BPS belum diatur.'], 400);
        }

        $tables = $service->getAllStaticTables($tenant->bps_domain_code);
        return response()->json(['data' => $tables]);
    }

    public function bpsSimpan(Request $request)
    {
        $request->validate([
            'subject_id' => 'required',
            'subject_name' => 'required|string',
            'table_id' => 'required',
            'table_title' => 'required|string',
        ]);

        $tenantId = auth()->user()->tenant_id;
        $tenant = \App\Models\Tenant::find($tenantId);

        if (!$tenant->bps_domain_code) {
            return back()->with('error', 'Kode domain BPS belum diatur.');
        }

        // Cek duplikat: apakah tabel BPS ini sudah dipilih?
        $exists = \App\Models\BpsDatasetMapping::where('tenant_id', $tenantId)
            ->where('domain_code', $tenant->bps_domain_code)
            ->where('table_id', $request->table_id)
            ->exists();

        if ($exists) {
            return back()->with('error', "Tabel BPS '{$request->table_title}' sudah pernah ditambahkan sebelumnya.");
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $tenantId, $tenant) {
            // 1. Buat dataset baru dengan sumber BPS
            // 1. Buat dataset baru dengan sumber BPS
            $dataset = SektoralDataset::create([
                'tenant_id' => $tenantId,
                'sektoral_opd_id' => null,
                'satudata_dataset_id' => null,
                'id_api_satudata' => null,
                'sumber' => 'BPS',
                'nama' => $request->table_title,
                'satuan' => null,
                'definisi' => 'Dataset dari BPS WebAPI. Subjek: ' . $request->subject_name,
                'konsep' => 'Data dari BPS WebAPI (Badan Pusat Statistik). Subjek: ' . $request->subject_name . '. Tabel: ' . $request->table_title . '. Nilai diambil dari file Excel resmi BPS.',
                'interpretasi' => 'Nilai mengikuti definisi dan metodologi BPS. Lihat file Excel asli dari BPS untuk catatan kaki, satuan, dan keterangan tambahan. Angka desimal menggunakan titik sebagai pemisah desimal (format internasional).',
            ]);

            // 2. Buat mapping
            \App\Models\BpsDatasetMapping::create([
                'tenant_id' => $tenantId,
                'sektoral_dataset_id' => $dataset->id,
                'domain_code' => $tenant->bps_domain_code,
                'subject_id' => (string) $request->subject_id,
                'subject_name' => $request->subject_name,
                'table_id' => (string) $request->table_id,
                'table_title' => $request->table_title,
                'table_type' => 'dynamic',
            ]);
        });

        return back()->with('sukses', "Dataset BPS '{$request->table_title}' berhasil ditambahkan. Klik Sync untuk menarik datanya.");
    }

    public function bpsSync($mappingId, \App\Services\BpsApiService $service)
    {
        $tenantId = auth()->user()->tenant_id;
        $mapping = \App\Models\BpsDatasetMapping::where('tenant_id', $tenantId)->findOrFail($mappingId);
        $dataset = $mapping->dataset;

        if (!$dataset) {
            return back()->with('error', 'Dataset terkait tidak ditemukan.');
        }

        // Ambil metadata tabel dari daftar statis (untuk dapat URL excel)
        $tenant = \App\Models\Tenant::find($tenantId);
        $allTables = $service->getAllStaticTables($tenant->bps_domain_code);
        $tableMeta = collect($allTables)->firstWhere('table_id', (int) $mapping->table_id);

        if (!$tableMeta || empty($tableMeta['excel'])) {
            return back()->with('error', 'URL Excel untuk tabel ini tidak ditemukan di API BPS.');
        }

        // Download Excel
        $excelContent = $service->downloadExcel($tableMeta['excel']);
        if (!$excelContent) {
            return back()->with('error', 'Gagal mengunduh file Excel dari BPS.');
        }

        // Simpan ke temp file & parse
        $tmpPath = storage_path('app/tmp_bps_' . $mapping->id . '.xlsx');
        file_put_contents($tmpPath, $excelContent);

        try {
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($tmpPath);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($tmpPath);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('BPS Excel parse error: ' . $e->getMessage());
            @unlink($tmpPath);
            return back()->with('error', 'Gagal parse file Excel: ' . $e->getMessage());
        }

        @unlink($tmpPath);

        if (empty($rows)) {
            return back()->with('error', 'File Excel kosong.');
        }

        // Deteksi baris header tahun (baris yang mengandung 2+ angka 4 digit yang valid: 2000-2100)
        $headerRowIndex = null;
        $tahunKolom = []; // [kolomIndex => tahun]
        foreach ($rows as $rowIdx => $row) {
            if ($rowIdx > 15) break; // Hanya cek 15 baris pertama
            $thCandidates = [];
            foreach ($row as $colIdx => $cell) {
                $val = trim((string) $cell);
                if (preg_match('/^(20\d{2})$/u', $val, $m)) {
                    $th = (int) $m[1];
                    if ($th >= 2000 && $th <= 2100) {
                        $thCandidates[$colIdx] = $th;
                    }
                }
            }
            if (count($thCandidates) >= 2) {
                $headerRowIndex = $rowIdx;
                $tahunKolom = $thCandidates;
                break;
            }
        }

        if ($headerRowIndex === null) {
            return back()->with('error', 'Tidak dapat mendeteksi baris header tahun di Excel. Format tidak standar.');
        }

        $totalDitarik = 0;
        $totalDilewati = 0;

        \Illuminate\Support\Facades\DB::transaction(function () use ($rows, $headerRowIndex, $tahunKolom, $dataset, &$totalDitarik, &$totalDilewati) {
            // Iterasi baris data (setelah header)
            for ($i = $headerRowIndex + 1; $i < count($rows); $i++) {
                $row = $rows[$i];
                if (empty($row)) continue;

                // Cari label kategori di kolom-kolom awal (indeks < kolom tahun pertama)
                $firstTahunCol = min(array_keys($tahunKolom));
                $labelParts = [];
                for ($c = 0; $c < $firstTahunCol; $c++) {
                    $v = trim((string) ($row[$c] ?? ''));
                    if ($v !== '' && !preg_match('/^\d+([.,]\d+)?$/', $v)) {
                        $labelParts[] = $v;
                    }
                }
                $kategori = !empty($labelParts) ? implode(' - ', $labelParts) : null;

                // Iterasi kolom tahun
                foreach ($tahunKolom as $colIdx => $tahun) {
                    $nilaiRaw = $row[$colIdx] ?? null;
                    if ($nilaiRaw === null || trim((string) $nilaiRaw) === '') continue;

                    $nilai = null;

                    // Jika data dari Excel sudah berupa angka (bukan string), langsung ambil
                    if (is_numeric($nilaiRaw)) {
                        $nilai = (float) $nilaiRaw;
                    } else {
                        // Jika berupa string, bersihkan secara cerdas
                        $str = trim((string) $nilaiRaw);
                        
                        // Cek format: apakah pakai koma desimal (misal "6,26") atau titik desimal (misal "6.26")
                        if (str_contains($str, ',') && str_contains($str, '.')) {
                            // Format Indonesia: 1.234,56 -> hapus titik, ganti koma jadi titik
                            $str = str_replace('.', '', $str);
                            $str = str_replace(',', '.', $str);
                        } elseif (str_contains($str, ',')) {
                            // Kemungkinan koma desimal: 6,26 -> ganti koma jadi titik
                            // Tapi jika 1,234 (ribuan) ini ambigu, kita asumsikan desimal jika hanya 1 koma.
                            $str = str_replace(',', '.', $str);
                        }
                        // Jika hanya ada titik (misal 6.26), biarkan saja karena PHP float menggunakan titik desimal.

                        // Hapus karakter non-numerik kecuali titik dan minus
                        $str = preg_replace('/[^0-9\.\-]/', '', $str);
                        
                        if (is_numeric($str)) {
                            $nilai = (float) $str;
                        }
                    }

                    if ($nilai === null) continue;

                    // Anti-timpa: cek manual
                    $adaManual = \App\Models\SektoralNilai::where('sektoral_dataset_id', $dataset->id)
                        ->where('tahun', $tahun)
                        ->where('kategori', $kategori)
                        ->whereNull('id_wilayah')
                        ->where('sumber_data', 'MANUAL')
                        ->exists();

                    if ($adaManual) {
                        $totalDilewati++;
                        continue;
                    }

                    \App\Models\SektoralNilai::updateOrCreate(
                        [
                            'sektoral_dataset_id' => $dataset->id,
                            'tahun' => $tahun,
                            'kategori' => $kategori,
                            'id_wilayah' => null,
                            'sumber_data' => 'BPS',
                        ],
                        [
                            'nilai' => $nilai,
                            'di_override_at' => null,
                        ]
                    );
                    $totalDitarik++;
                }
            }
        });

        $mapping->update(['last_synced_at' => now()]);

        return back()->with('sukses', "Sync BPS selesai. Nilai ditarik: {$totalDitarik}, dilewati karena MANUAL: {$totalDilewati}.");
    }

    public function bpsHapus($mappingId)
    {
        $tenantId = auth()->user()->tenant_id;
        $mapping = \App\Models\BpsDatasetMapping::where('tenant_id', $tenantId)->findOrFail($mappingId);
        $dataset = $mapping->dataset;

        \Illuminate\Support\Facades\DB::transaction(function () use ($mapping, $dataset) {
            $mapping->delete();
            if ($dataset) {
                // Hapus dataset beserta nilai & indikatornya (cascade via FK)
                $dataset->delete();
            }
        });

        return back()->with('sukses', 'Dataset BPS beserta datanya berhasil dihapus.');
    }

    // =========================================================================
    // FASE 15: BPS DYNAMIC TABLE (JSON)
    // =========================================================================

    public function bpsDinamisIndex()
    {
        $tenantId = auth()->user()->tenant_id;
        $mappings = \App\Models\BpsDynamicMapping::where('tenant_id', $tenantId)->with('dataset')->orderByDesc('created_at')->get();
        
        return view('operator.bappeda.master.sektoral.bps-dinamis', compact('mappings'));
    }

    public function bpsDinamisAjaxVariables(\App\Services\BpsApiService $service)
    {
        $tenant = \App\Models\Tenant::find(auth()->user()->tenant_id);
        if (!$tenant->bps_domain_code) {
            return response()->json(['error' => 'Kode domain BPS belum diatur.'], 400);
        }

        $variables = $service->getAllVariables($tenant->bps_domain_code);
        
        // Format untuk kebutuhan Tom Select: { value: var_id, text: "title (sub_name)" }
        $formatted = array_map(function($v) {
            return [
                'value' => (string) $v['var_id'],
                'text' => $v['title'] . ' (' . ($v['sub_name'] ?? '-') . ')',
                'title' => $v['title']
            ];
        }, $variables);

        return response()->json(['data' => $formatted]);
    }

    public function bpsDinamisSimpan(Request $request)
    {
        $request->validate([
            'var_id' => 'required|string|max:50',
            'nama_indikator' => 'required|string|max:255',
        ]);

        $tenantId = auth()->user()->tenant_id;
        $tenant = \App\Models\Tenant::find($tenantId);

        // Cek duplikat
        $exists = \App\Models\BpsDynamicMapping::where('tenant_id', $tenantId)
            ->where('var_id', $request->var_id)->exists();

        if ($exists) {
            return back()->with('error', 'Variabel ID ini sudah pernah ditambahkan.');
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $tenantId, $tenant) {
            $dataset = SektoralDataset::create([
                'tenant_id' => $tenantId,
                'sumber' => 'BPS',
                'nama' => $request->nama_indikator,
                'definisi' => 'Data dari BPS WebAPI Tabel Dinamis (JSON).',
            ]);

            \App\Models\BpsDynamicMapping::create([
                'tenant_id' => $tenantId,
                'sektoral_dataset_id' => $dataset->id,
                'nama_indikator' => $request->nama_indikator,
                'var_id' => $request->var_id,
                'domain_code' => $tenant->bps_domain_code,
            ]);
        });

        return back()->with('sukses', 'Variabel dinamis berhasil ditambahkan. Silakan klik Sync.');
    }

    public function bpsDinamisSync($id, \App\Services\BpsApiService $service)
    {
        $tenantId = auth()->user()->tenant_id;
        $mapping = \App\Models\BpsDynamicMapping::where('tenant_id', $tenantId)->findOrFail($id);
        $dataset = $mapping->dataset;

        // 1. Dapatkan daftar tahun (th_id)
        $periods = $service->getPeriods($mapping->domain_code, $mapping->var_id);
        if (empty($periods)) {
            return back()->with('error', 'Tidak ada periode (tahun) yang ditemukan untuk variabel ini.');
        }

        $totalDitarik = 0;
        $totalDilewati = 0;

        \Illuminate\Support\Facades\DB::transaction(function () use ($periods, $service, $mapping, $dataset, &$totalDitarik, &$totalDilewati) {
            foreach ($periods as $period) {
                // Pengaman: pastikan formatnya array dan punya th_id
                if (!is_array($period) || !isset($period['th_id'])) {
                    continue;
                }
                
                $thId = (string) $period['th_id'];
                
                // 2. Tarik data JSON untuk tahun ini
                $data = $service->getDynamicData($mapping->domain_code, $mapping->var_id, $thId);
                
                foreach ($data as $item) {
                    $tahun = (int) $item['tahun'];
                    $kategori = $item['kategori'];
                    $nilai = $item['nilai'];

                    // 3. Cek Anti-Timpa MANUAL
                    $adaManual = \App\Models\SektoralNilai::where('sektoral_dataset_id', $dataset->id)
                        ->where('tahun', $tahun)
                        ->where('kategori', $kategori)
                        ->whereNull('id_wilayah')
                        ->where('sumber_data', 'MANUAL')
                        ->exists();

                    if ($adaManual) {
                        $totalDilewati++;
                        continue;
                    }

                    // 4. Simpan/Update
                    \App\Models\SektoralNilai::updateOrCreate(
                        [
                            'sektoral_dataset_id' => $dataset->id,
                            'tahun' => $tahun,
                            'kategori' => $kategori,
                            'id_wilayah' => null,
                            'sumber_data' => 'BPS',
                        ],
                        [
                            'nilai' => $nilai,
                            'di_override_at' => null,
                        ]
                    );
                    $totalDitarik++;
                }
            }
        });

        $mapping->update(['last_synced_at' => now()]);

        return back()->with('sukses', "Sync BPS Dinamis selesai. Nilai ditarik: {$totalDitarik}, dilewati (MANUAL): {$totalDilewati}.");
    }

    public function bpsDinamisHapus($id)
    {
        $tenantId = auth()->user()->tenant_id;
        $mapping = \App\Models\BpsDynamicMapping::where('tenant_id', $tenantId)->findOrFail($id);
        
        \Illuminate\Support\Facades\DB::transaction(function () use ($mapping) {
            $mapping->delete();
            if ($mapping->dataset) {
                $mapping->dataset->delete();
            }
        });

        return back()->with('sukses', 'Variabel dinamis dan dataset terkait berhasil dihapus.');
    }
}