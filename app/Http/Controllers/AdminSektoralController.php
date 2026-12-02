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
        $query = SektoralOpd::where('tenant_id', $tenantId);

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

        $cacheKey = "sync_progress_{$tenantId}";
        $progress = Cache::get($cacheKey, [
            'status' => 'IDLE', 'percentage' => 0, 'message' => 'Siap disinkronisasi.'
        ]);

        return view('operator.bappeda.master.sektoral.index', compact(
            'opds', 'allOpds', 'progress', 'totalOpd', 'totalPrioritas', 'lastSyncTime'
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
                ['nama' => $opd['nama']] // HANYA nama, hapus 'is_prioritas' => false
            );
            $count++;
        }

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

        return back()->with('sukses', 'Sinkronisasi dimulai di latar belakang.');
    }

    public function runWorker()
    {
        // Matikan batas waktu eksekusi agar proses panjang tidak terputus
        set_time_limit(0);
        
        // Jalankan antrean
        \Illuminate\Support\Facades\Artisan::call('queue:work', [
            '--stop-when-empty' => true,
            '--tries' => 1,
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
            // Langsung hapus cache, agar status kembali IDLE bersih tanpa box kuning
            Cache::forget($cacheKey); 
            
            return back()->with('sukses', 'Sinkronisasi berhasil dibatalkan.');
        }

        return back()->with('error', 'Tidak ada sinkronisasi yang berjalan.');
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

    // --- FITUR BARU: DETAIL DATASET ---
    public function datasetDetail($dataset_id)
    {
        $tenantId = auth()->user()->tenant_id;
        $dataset = SektoralDataset::where('tenant_id', $tenantId)
            ->with(['nilais', 'indikators.wilayah'])
            ->findOrFail($dataset_id);

        // Siapkan data untuk Chart.js
        $years = $dataset->nilais->pluck('tahun')->toArray();
        $values = $dataset->nilais->pluck('nilai')->toArray();

        return view('operator.bappeda.master.sektoral.dataset-detail', compact('dataset', 'years', 'values'));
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

        $kategoris = $query->orderBy('nama_kategori')->paginate(20)->withQueryString();
        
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
        $datasets = SektoralDataset::where('tenant_id', $tenantId)->orderBy('nama')->get();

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
        $mapping->delete();

        return back()->with('sukses', 'Pemetaan dataset berhasil dihapus.');
    }
}