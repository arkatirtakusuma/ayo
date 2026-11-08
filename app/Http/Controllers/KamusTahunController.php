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
        $tahunSumberClone = $tahunList->filter(fn ($t) => $t->total_item > 0)->pluck('tahun')->values();
        $tahunOpen = $tahunList->firstWhere('status.value', \App\Enums\StatusKamusTahun::OPEN->value);

        $siklusMap = \App\Models\KonfigurasiSiklus::whereIn('tahun_siklus', $tahunList->pluck('tahun'))
            ->get()
            ->keyBy('tahun_siklus');

        // Hitung usulan warga per tahun
        $usulanCounts = \App\Models\Usulan::select('tahun_siklus', \Illuminate\Support\Facades\DB::raw('count(*) as total'))
            ->groupBy('tahun_siklus')
            ->pluck('total', 'tahun_siklus');

        return view('operator.bappeda.kamus-tahun.index', compact(
            'tahunList', 'tahunSumberClone', 'tahunOpen', 'siklusMap', 'usulanCounts'
        ));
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
        $validated = $request->validate([
            'confirm'            => "required|in:{$tahun}",
            'alasan_tutup_awal'  => 'nullable|string|min:10|max:500',
        ], [
            'confirm.in'               => "Konfirmasi gagal. Ketik persis: {$tahun}",
            'alasan_tutup_awal.min'    => 'Alasan penutupan awal minimal 10 karakter.',
        ]);

        try {
            $this->kamus->close(
                $tahun,
                $request->user(),
                $validated['alasan_tutup_awal'] ?? null,
            );

            return redirect()
                ->route('operator.bappeda.kamus-tahun.index')
                ->with('sukses', "Kamus {$tahun} berhasil ditutup.");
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

    public function revertToDraft(Request $request, int $tahun)
    {
        $validated = $request->validate([
            'confirm' => "required|in:{$tahun}",
            'alasan'  => 'nullable|string|min:10|max:500',
        ], [
            'confirm.in' => "Konfirmasi gagal. Ketik persis: {$tahun}",
        ]);

        try {
            $this->kamus->revertToDraft(
                $tahun,
                $request->user(),
                $validated['alasan'] ?? null,
            );

            return redirect()
                ->route('operator.bappeda.kamus-tahun.index')
                ->with('sukses', "Kamus {$tahun} berhasil dikembalikan ke DRAFT. Anda bisa mengedit item atau membukanya kembali.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Cek apakah tahun kamus boleh dihapus.
     * Return array: ['bisa' => bool, 'alasan' => string]
     */
    private function bisaDihapus(int $tahun): array
    {
        $tenantId = auth()->user()->tenant_id;

        // Guard 1: Hanya DRAFT
        $kamusTahun = \App\Models\KamusTahun::where('tenant_id', $tenantId)
            ->where('tahun_kamus', $tahun)
            ->first();

        if (! $kamusTahun) {
            return ['bisa' => false, 'alasan' => "Data kamus tahun {$tahun} tidak ditemukan."];
        }

        if (! $kamusTahun->isDraft()) {
            // Aman untuk cast enum maupun string
            $statusLabel = $kamusTahun->status instanceof \App\Enums\StatusKamusTahun
                ? $kamusTahun->status->value
                : (string) $kamusTahun->status;

            return [
                'bisa' => false,
                'alasan' => "Hanya tahun berstatus DRAFT yang bisa dihapus. Status saat ini: {$statusLabel}. Revert ke DRAFT terlebih dahulu.",
            ];
        }

        // Guard 2: Tidak ada usulan yang memakai item kamus tahun ini
        $itemIds = \App\Models\ItemKamusUsulan::where('tenant_id', $tenantId)
            ->where('tahun_kamus', $tahun)
            ->pluck('id');

        if ($itemIds->isNotEmpty()) {
            $jumlahUsulan = \App\Models\Usulan::where('tenant_id', $tenantId)
                ->whereIn('id_item_kamus', $itemIds)
                ->count();

            if ($jumlahUsulan > 0) {
                return [
                    'bisa' => false,
                    'alasan' => "Tidak bisa dihapus. Ada {$jumlahUsulan} usulan warga yang memakai item kamus tahun {$tahun}.",
                ];
            }
        }

        return ['bisa' => true, 'alasan' => ''];
    }

    /**
     * Hapus kamus tahun DRAFT beserta seluruh item, kategori, kriteria, dan embedding-nya.
     */
    public function destroy(Request $request, int $tahun)
    {
        $request->validate([
            'konfirmasi_tahun' => 'required|integer',
        ]);

        if ((int) $request->konfirmasi_tahun !== $tahun) {
            return back()->with('error', 'Konfirmasi tahun tidak cocok. Harap ketik ulang tahun yang ingin dihapus.');
        }

        // Validasi guard
        $cek = $this->bisaDihapus($tahun);
        if (! $cek['bisa']) {
            return back()->with('error', $cek['alasan']);
        }

        $tenantId = auth()->user()->tenant_id;

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            // 0. Snapshot KamusTahun sebelum dihapus (untuk audit log)
            $kamus = \App\Models\KamusTahun::where('tenant_id', $tenantId)
                ->where('tahun_kamus', $tahun)
                ->first();

            // 1. Hapus kriteria kewenangan & regulasi
            $itemIds = \App\Models\ItemKamusUsulan::where('tenant_id', $tenantId)
                ->where('tahun_kamus', $tahun)
                ->pluck('id');

            if ($itemIds->isNotEmpty()) {
                \App\Models\ItemKriteriaKewenangan::whereIn('id_item', $itemIds)->delete();
                \App\Models\KamusRegulasi::whereIn('id_item', $itemIds)->delete();
            }

            // 2. Hapus item kamus
            \App\Models\ItemKamusUsulan::where('tenant_id', $tenantId)
                ->where('tahun_kamus', $tahun)
                ->delete();

            // 3. Hapus kategori
            \App\Models\KategoriItem::where('tenant_id', $tenantId)
                ->where('tahun_kamus', $tahun)
                ->delete();

            // 4. Hapus KamusTahun
            \App\Models\KamusTahun::where('tenant_id', $tenantId)
                ->where('tahun_kamus', $tahun)
                ->delete();

            // 5. Audit log
            app(\App\Services\AuditService::class)->log(
                aksi: \App\Enums\JenisAksi::DELETE,
                entitas: \App\Enums\EntitasAudit::KAMUS,
                idEntitas: $kamus?->id,
                dataLama: [
                    'tahun_kamus' => $tahun,
                    'status'      => $kamus?->status instanceof \App\Enums\StatusKamusTahun
                        ? $kamus->status->value
                        : $kamus?->status,
                    'jumlah_item' => $itemIds->count(),
                ],
                catatan: "Hapus Kamus Tahun {$tahun} (DRAFT)",
            );

            \Illuminate\Support\Facades\DB::commit();

            return back()->with('sukses', "Kamus tahun {$tahun} berhasil dihapus.");
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            \Log::error("Gagal hapus kamus tahun {$tahun}: " . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return back()->with('error', 'Gagal menghapus: ' . $e->getMessage());
        }
    }
}