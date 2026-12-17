<?php

namespace App\Http\Controllers;

use App\Models\KategoriItem;
use App\Models\SektoralDataset;
use App\Models\SektoralKategoriMapping;
use App\Models\SektoralKategoriSuggestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AutoMapSektoralController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunKamus = (int) $request->input('tahun', KategoriItem::where('tenant_id', $tenantId)->where('aktif', true)->max('tahun_kamus') ?: (function_exists('tahun_siklus_aktif') ? tahun_siklus_aktif() : date('Y')));

        $status = $request->input('status', 'PENDING');
        if (!in_array($status, ['PENDING', 'APPROVED', 'REJECTED'])) $status = 'PENDING';

        $suggestions = SektoralKategoriSuggestion::where('tenant_id', $tenantId)
            ->where('tahun_kamus', $tahunKamus)
            ->where('status_approval', $status)
            ->with(['dataset:id,nama', 'kategoriItem:id,nama_kategori', 'reviewer:id,name'])
            ->orderByDesc('relevansi')
            ->paginate(30)
            ->withQueryString();

        // Detect conflict: kalau mapping sudah ada untuk pair yang sama
        $conflictIds = [];
        if ($status === 'PENDING') {
            foreach ($suggestions as $s) {
                $exists = SektoralKategoriMapping::where('tenant_id', $tenantId)
                    ->where('tahun_kamus', $s->tahun_kamus)
                    ->where('id_kategori_item', $s->id_kategori_item)
                    ->where('sektoral_dataset_id', $s->sektoral_dataset_id)
                    ->exists();
                if ($exists) $conflictIds[] = $s->id;
            }
        }

        $stats = [
            'pending' => SektoralKategoriSuggestion::where('tenant_id', $tenantId)->where('tahun_kamus', $tahunKamus)->where('status_approval', 'PENDING')->count(),
            'approved' => SektoralKategoriSuggestion::where('tenant_id', $tenantId)->where('tahun_kamus', $tahunKamus)->where('status_approval', 'APPROVED')->count(),
            'rejected' => SektoralKategoriSuggestion::where('tenant_id', $tenantId)->where('tahun_kamus', $tahunKamus)->where('status_approval', 'REJECTED')->count(),
        ];

        $progress = Cache::get("automap_progress_{$tenantId}", [
            'status' => 'IDLE', 'percentage' => 0, 'message' => 'Siap diproses.',
        ]);

        // Data untuk dropdown mode granular
        $allOpds = \App\Models\SektoralOpd::where('tenant_id', $tenantId)
            ->orderBy('nama')->get(['id', 'nama']);
        $allDatasets = SektoralDataset::where('tenant_id', $tenantId)
            ->whereNotNull('nama')->where('nama', '!=', '')
            ->orderBy('nama')->get(['id', 'nama']);
        $allKategoris = KategoriItem::where('tenant_id', $tenantId)
            ->where('tahun_kamus', $tahunKamus)->where('aktif', true)
            ->orderBy('nama_kategori')->get(['id', 'nama_kategori']);

        // ✅ Tahap 5C: Daftar tahun kamus untuk year picker
        $tahunList = KategoriItem::where('tenant_id', $tenantId)
            ->distinct()
            ->orderBy('tahun_kamus', 'desc')
            ->pluck('tahun_kamus');

        return view('operator.bappeda.master.sektoral.auto-map', compact(
            'suggestions', 'stats', 'progress', 'status', 'tahunKamus', 'conflictIds',
            'allOpds', 'allDatasets', 'allKategoris', 'tahunList'
        ));
    }

    public function trigger(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;

        // ✅ Tahap 5C: Terima tahun_kamus dari form, fallback ke default
        $tahunKamus = $request->input('tahun_kamus');
        if (!$tahunKamus) {
            $tahunKamus = KategoriItem::where('tenant_id', $tenantId)->where('aktif', true)->max('tahun_kamus');
            if (!$tahunKamus) $tahunKamus = function_exists('tahun_siklus_aktif') ? tahun_siklus_aktif() : date('Y');
        }
        $tahunKamus = (int) $tahunKamus;

        $cacheKey = "automap_progress_{$tenantId}";
        $current = Cache::get($cacheKey);
        if ($current && ($current['status'] ?? null) === 'RUNNING') {
            return back()->with('error', 'Auto-map sedang berjalan.');
        }

        // Parse mode & parameter dari UI
        $mode = $request->input('mode', 'all');
        $specificId = $request->input('specific_id');
        $minScore = (int) $request->input('min_score', 60);
        $skipEmbedded = $request->boolean('skip_embedded');

        $datasetIds = null;
        $opdId = null;
        $kategoriId = null;

        if ($mode === 'opd' && $specificId) {
            $opdId = (int) $specificId;
        } elseif ($mode === 'dataset' && $specificId) {
            $datasetIds = (string) $specificId; // command handle as comma-separated string
        } elseif ($mode === 'kategori' && $specificId) {
            $kategoriId = (int) $specificId;
        }

        Cache::put($cacheKey, [
            'status' => 'RUNNING',
            'percentage' => 0,
            'message' => 'Mengirim ke antrean...',
        ], now()->addHours(2));

        \App\Jobs\AutoMapSektoralJob::dispatch(
            $tenantId,
            (int) $tahunKamus,
            null,
            $minScore,
            $datasetIds,
            $opdId,
            $kategoriId,
            $skipEmbedded
        );

        return back()
            ->with('sukses', 'Auto-map dimulai di latar belakang. Proses berjalan, jangan menutup halaman ini.')
            ->with('alert_title', 'Auto-Map Dimulai');
    }

    public function progress()
    {
        $tenantId = auth()->user()->tenant_id;
        return response()->json(Cache::get("automap_progress_{$tenantId}", [
            'status' => 'IDLE', 'percentage' => 0, 'message' => 'Idle',
        ]));
    }

    public function runWorker()
    {
        set_time_limit(0);
        \Illuminate\Support\Facades\Artisan::call('queue:work', [
            '--stop-when-empty' => true,
            '--tries' => 1,
            '--timeout' => 3600,
            '--memory' => 1024,
            '--quiet' => true,
        ]);
        return response()->json(['status' => 'done']);
    }

    public function cancel()
    {
        $tenantId = auth()->user()->tenant_id;
        $cacheKey = "automap_progress_{$tenantId}";

        $current = Cache::get($cacheKey);
        if ($current && ($current['status'] ?? null) === 'RUNNING') {
            // Set status CANCELLED (BUKAN forget) agar worker bisa mendeteksi dan berhenti
            Cache::put($cacheKey, [
                'status' => 'CANCELLED',
                'percentage' => $current['percentage'] ?? 0,
                'message' => 'Auto-map dibatalkan oleh pengguna pukul ' . now()->format('H:i') . ' WIB.',
            ], now()->addHours(2));

            return back()->with('sukses', 'Permintaan pembatalan diterima. Worker akan berhenti di dataset berikutnya.')
                ->with('alert_title', 'Pembatalan Diproses');
        }

        return back()->with('error', 'Tidak ada proses auto-map yang sedang berjalan.');
    }

    // ✅ Tahap 5B: Cancel approval + cancel rejection
    public function cancelApproval($id)
    {
        $tenantId = auth()->user()->tenant_id;
        $suggestion = SektoralKategoriSuggestion::where('tenant_id', $tenantId)->findOrFail($id);

        if ($suggestion->status_approval !== 'APPROVED') {
            return back()->with('error', 'Suggestion tidak dalam status APPROVED.');
        }

        DB::transaction(function () use ($suggestion, $tenantId) {
            // Hapus mapping yang terkait (kalau ada)
            SektoralKategoriMapping::where('tenant_id', $tenantId)
                ->where('tahun_kamus', $suggestion->tahun_kamus)
                ->where('id_kategori_item', $suggestion->id_kategori_item)
                ->where('sektoral_dataset_id', $suggestion->sektoral_dataset_id)
                ->delete();

            // Reset suggestion ke PENDING
            $suggestion->update([
                'status_approval' => 'PENDING',
                'reviewed_at' => null,
                'reviewed_by' => null,
            ]);
        });

        return back()
            ->with('sukses', 'Approval dibatalkan. Mapping dihapus, suggestion dikembalikan ke Perlu Review.')
            ->with('alert_title', 'Approval Dibatalkan');
    }

    public function cancelRejection($id)
    {
        $tenantId = auth()->user()->tenant_id;
        $suggestion = SektoralKategoriSuggestion::where('tenant_id', $tenantId)->findOrFail($id);

        if ($suggestion->status_approval !== 'REJECTED') {
            return back()->with('error', 'Suggestion tidak dalam status REJECTED.');
        }

        $suggestion->update([
            'status_approval' => 'PENDING',
            'reviewed_at' => null,
            'reviewed_by' => null,
        ]);

        return back()
            ->with('sukses', 'Suggestion dikembalikan ke Perlu Review.')
            ->with('alert_title', 'Suggestion Dikembalikan');
    }

    public function approve(Request $request, $id)
    {
        $tenantId = auth()->user()->tenant_id;
        $suggestion = SektoralKategoriSuggestion::where('tenant_id', $tenantId)->findOrFail($id);

        if ($suggestion->status_approval !== 'PENDING') {
            return back()->with('error', 'Suggestion sudah diproses sebelumnya.');
        }

        $force = $request->boolean('force');
        $existing = SektoralKategoriMapping::where('tenant_id', $tenantId)
            ->where('tahun_kamus', $suggestion->tahun_kamus)
            ->where('id_kategori_item', $suggestion->id_kategori_item)
            ->where('sektoral_dataset_id', $suggestion->sektoral_dataset_id)
            ->first();

        if ($existing && !$force) {
            return back()->with('warning', 'Sudah ada mapping untuk pair ini. Kirim ulang dengan konfirmasi timpa.');
        }

        DB::transaction(function () use ($suggestion, $tenantId) {
            SektoralKategoriMapping::updateOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'tahun_kamus' => $suggestion->tahun_kamus,
                    'id_kategori_item' => $suggestion->id_kategori_item,
                    'sektoral_dataset_id' => $suggestion->sektoral_dataset_id,
                ],
                [
                    'relevansi' => $suggestion->relevansi,
                    'catatan' => $suggestion->ai_alasan,
                    'dibuat_oleh' => auth()->id(),
                ]
            );

            $suggestion->update([
                'status_approval' => 'APPROVED',
                'reviewed_at' => now(),
                'reviewed_by' => auth()->id(),
            ]);
        });

        return back()
            ->with('sukses', 'Suggestion disetujui dan masuk ke mapping.')
            ->with('alert_title', 'Suggestion Disetujui');
    }

    public function reject($id)
    {
        $tenantId = auth()->user()->tenant_id;
        $suggestion = SektoralKategoriSuggestion::where('tenant_id', $tenantId)->findOrFail($id);

        if ($suggestion->status_approval !== 'PENDING') {
            return back()->with('error', 'Suggestion sudah diproses sebelumnya.');
        }

        $suggestion->update([
            'status_approval' => 'REJECTED',
            'reviewed_at' => now(),
            'reviewed_by' => auth()->id(),
        ]);

        return back()
            ->with('sukses', 'Suggestion ditolak.')
            ->with('alert_title', 'Suggestion Ditolak');
    }

    public function updateSuggestion(Request $request, $id)
    {
        $tenantId = auth()->user()->tenant_id;
        $suggestion = SektoralKategoriSuggestion::where('tenant_id', $tenantId)->findOrFail($id);

        // Hanya PENDING yang boleh diedit
        if ($suggestion->status_approval !== 'PENDING') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya suggestion berstatus PENDING yang bisa diedit. Status saat ini: ' . $suggestion->status_approval,
            ], 422);
        }

        $validated = $request->validate([
            'relevansi' => 'required|integer|min:0|max:100',
            'ai_alasan' => 'nullable|string|max:2000',
        ]);

        $suggestion->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Suggestion berhasil diperbarui.',
            'data' => [
                'id' => $suggestion->id,
                'relevansi' => $suggestion->relevansi,
                'ai_alasan' => $suggestion->ai_alasan,
            ],
        ]);
    }

    public function approveAll()
    {
        $tenantId = auth()->user()->tenant_id;
        $pending = SektoralKategoriSuggestion::where('tenant_id', $tenantId)
            ->where('status_approval', 'PENDING')->get();

        $approved = 0;
        $skipped = 0;

        DB::transaction(function () use ($pending, $tenantId, &$approved, &$skipped) {
            foreach ($pending as $s) {
                $exists = SektoralKategoriMapping::where('tenant_id', $tenantId)
                    ->where('tahun_kamus', $s->tahun_kamus)
                    ->where('id_kategori_item', $s->id_kategori_item)
                    ->where('sektoral_dataset_id', $s->sektoral_dataset_id)
                    ->exists();

                if ($exists) {
                    $skipped++;
                    continue;
                }

                SektoralKategoriMapping::create([
                    'tenant_id' => $tenantId,
                    'tahun_kamus' => $s->tahun_kamus,
                    'id_kategori_item' => $s->id_kategori_item,
                    'sektoral_dataset_id' => $s->sektoral_dataset_id,
                    'relevansi' => $s->relevansi,
                    'catatan' => $s->ai_alasan,
                    'dibuat_oleh' => auth()->id(),
                ]);

                $s->update([
                    'status_approval' => 'APPROVED',
                    'reviewed_at' => now(),
                    'reviewed_by' => auth()->id(),
                ]);
                $approved++;
            }
        });

        return back()
            ->with('sukses', "{$approved} suggestion disetujui. {$skipped} dilewati karena sudah ada mapping manual (review manual).")
            ->with('alert_title', 'Bulk Approve Selesai');
    }

    public function rejectAll()
    {
        $tenantId = auth()->user()->tenant_id;
        $count = SektoralKategoriSuggestion::where('tenant_id', $tenantId)
            ->where('status_approval', 'PENDING')
            ->update([
                'status_approval' => 'REJECTED',
                'reviewed_at' => now(),
                'reviewed_by' => auth()->id(),
            ]);

        return back()
            ->with('sukses', "{$count} suggestion ditolak.")
            ->with('alert_title', 'Bulk Reject Selesai');
    }
}