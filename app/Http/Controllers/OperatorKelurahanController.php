<?php

namespace App\Http\Controllers;

use App\Enums\AlasanPenolakan;
use App\Enums\Kewenangan;
use App\Enums\LevelPenolakan;
use App\Enums\StatusUsulan;
use App\Models\ItemKamusUsulan;
use App\Models\ItemKriteriaKewenangan;
use App\Models\Penolakan;
use App\Models\RiwayatStatus;
use App\Models\Skpd;
use App\Models\Usulan;
use App\Services\KewenanganService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperatorKelurahanController extends Controller
{
    public function __construct(
        private KewenanganService $kewenangan,
    ) {}

    public function antrean(Request $request)
    {
        $user = $request->user();

        $query = Usulan::with(['warga', 'itemKamus', 'wilayah'])
            ->where('id_wilayah', $user->id_wilayah)
            ->whereIn('status', [
                StatusUsulan::USULAN_BARU->value,
                StatusUsulan::DIVERIFIKASI->value,
            ]);

        $tab = $request->query('tab', 'semua');
        if ($tab === 'baru') {
            $query->where('status', StatusUsulan::USULAN_BARU->value);
        } elseif ($tab === 'perlu_pencocokan') {
            $query->whereNull('id_item_kamus');
        }

        $usulan = $query->orderBy('sla_deadline')->paginate(20);

        $stats = [
            'baru' => Usulan::where('id_wilayah', $user->id_wilayah)
                ->where('status', StatusUsulan::USULAN_BARU->value)->count(),
            'hampir_sla' => Usulan::where('id_wilayah', $user->id_wilayah)
                ->whereNotNull('sla_deadline')
                ->whereBetween('sla_deadline', [now(), now()->addDays(2)])
                ->whereNotIn('status', ['SELESAI', 'DIARSIPKAN', 'LEWAT_SLA'])->count(),
            'lewat_sla' => Usulan::where('id_wilayah', $user->id_wilayah)
                ->where('status', StatusUsulan::LEWAT_SLA->value)->count(),
            'selesai_bulan_ini' => Usulan::where('id_wilayah', $user->id_wilayah)
                ->where('status', StatusUsulan::SELESAI->value)
                ->whereMonth('updated_at', now()->month)
                ->whereYear('updated_at', now()->year)
                ->count(),
        ];

        return view('operator.kelurahan.antrean', compact('usulan', 'stats', 'tab'));
    }

    public function semua(Request $request)
    {
        $user = $request->user();

        $usulan = Usulan::with(['warga', 'itemKamus', 'wilayah'])
            ->where('id_wilayah', $user->id_wilayah)
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('operator.kelurahan.semua', compact('usulan'));
    }

    public function konsep()
    {
        return view('operator.kelurahan.konsep');
    }

    public function detail(Request $request, int $id)
    {
        $user = $request->user();

        $usulan = Usulan::with([
            'warga', 'itemKamus.kategori', 'wilayah.induk',
            'rekomendasiAi.itemKamus.kategori',
            'keputusanKewenangan.kriteria',
            'riwayatStatus',
            'penerusanSkpd.skpd',
            'penolakan',
        ])
            ->where('id_wilayah', $user->id_wilayah)
            ->findOrFail($id);

        // Data untuk form putuskan
        $allItems = ItemKamusUsulan::with('kategori')
            ->where('tahun_kamus', $usulan->tahun_siklus)
            ->where('aktif', true)
            ->orderBy('nama_item')
            ->get();

        $kriteriaByItem = [];
        foreach ($allItems as $item) {
            $kriteriaByItem[$item->id] = $item->kriteria()
                ->where('aktif', true)
                ->orderBy('prioritas')
                ->with('skpdPelaksana')
                ->get();
        }

        $allSkpd = Skpd::orderBy('nama')->get();

        $canProcess = in_array($usulan->status->value, [
            StatusUsulan::USULAN_BARU->value,
            StatusUsulan::DIVERIFIKASI->value,
        ]);

        return view('operator.kelurahan.detail', compact(
            'usulan', 'allItems', 'kriteriaByItem', 'allSkpd', 'canProcess'
        ));
    }

    public function putuskan(Request $request, int $id)
    {
        $user = $request->user();
        $usulan = Usulan::where('id_wilayah', $user->id_wilayah)->findOrFail($id);

        if (! in_array($usulan->status->value, [
            StatusUsulan::USULAN_BARU->value,
            StatusUsulan::DIVERIFIKASI->value,
        ])) {
            return back()->withErrors(['putuskan' => 'Usulan tidak dalam status yang bisa diputuskan.']);
        }

        $mode = $request->input('mode');

        $rules = [
            'id_item_kamus' => 'required|exists:item_kamus_usulan,id',
            'mode' => 'required|in:kriteria,manual',
            'catatan' => 'nullable|string|max:500',
        ];

        if ($mode === 'kriteria') {
            $rules['id_kriteria'] = 'required|exists:item_kriteria_kewenangan,id';
        } elseif ($mode === 'manual') {
            $rules['kewenangan_manual'] = 'required|in:KELURAHAN,KECAMATAN,SKPD,KOTA';
            $rules['alasan_override'] = 'required|string|max:500';

            if ($request->input('kewenangan_manual') === 'SKPD') {
                $rules['id_skpd_manual'] = 'required|exists:skpd,id';
            }
        }

        $validated = $request->validate($rules);

        try {
            DB::transaction(function () use ($usulan, $validated, $user) {
                $item = ItemKamusUsulan::findOrFail($validated['id_item_kamus']);

                if ((int) $usulan->id_item_kamus !== (int) $item->id) {
                    $usulan->forceFill([
                        'id_item_kamus' => $item->id,
                        'id_kategori_item' => $item->id_kategori_item,
                    ])->save();
                }

                if ($validated['mode'] === 'kriteria') {
                    $kriteria = ItemKriteriaKewenangan::findOrFail($validated['id_kriteria']);
                    $this->kewenangan->putuskanBerdasarkanKriteria(
                        $usulan->fresh(),
                        $kriteria,
                        $user,
                        $validated['catatan'] ?? null,
                        'KELURAHAN',
                    );
                } else {
                    $skpd = ! empty($validated['id_skpd_manual'])
                        ? Skpd::find($validated['id_skpd_manual'])
                        : null;
                    $this->kewenangan->putuskanManual(
                        $usulan->fresh(),
                        Kewenangan::from($validated['kewenangan_manual']),
                        $user,
                        $skpd,
                        $validated['alasan_override'],
                        'KELURAHAN',
                    );
                }

                // TAMBAHAN: audit log
                app(\App\Services\AuditService::class)->log(
                    \App\Enums\JenisAksi::TOLAK,
                    \App\Enums\EntitasAudit::USULAN,
                    $usulan->id,
                    ['status' => $statusLama->value],
                    [
                        'status' => StatusUsulan::DITOLAK_KELURAHAN->value,
                        'alasan' => $validated['alasan'],
                    ],
                    "Ditolak kelurahan: {$validated['catatan']}",
                );

            });
        } catch (\Throwable $e) {
            \Log::error('Gagal putuskan kewenangan', [
                'usulan_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return back()->withErrors(['putuskan' => 'Gagal memproses: ' . $e->getMessage()])->withInput();
        }

        return redirect()->route('operator.kelurahan.detail', $id)
            ->with('sukses', 'Usulan berhasil diputuskan.');
    }

    public function tolak(Request $request, int $id)
    {
        $user = $request->user();
        $usulan = Usulan::where('id_wilayah', $user->id_wilayah)->findOrFail($id);

        if (! in_array($usulan->status->value, [
            StatusUsulan::USULAN_BARU->value,
            StatusUsulan::DIVERIFIKASI->value,
        ])) {
            return back()->withErrors(['tolak' => 'Usulan tidak dalam status yang bisa ditolak.']);
        }

        $validated = $request->validate([
            'alasan' => 'required|in:BUKAN_KEWENANGAN,DI_LUAR_WILAYAH,SUDAH_ADA_PROGRAM,DATA_TIDAK_LENGKAP,DUPLIKAT,LAINNYA',
            'catatan' => 'required|string|max:500',
        ]);

        try {
            DB::transaction(function () use ($usulan, $validated, $user) {
                $statusLama = $usulan->status;

                Penolakan::create([
                    'id_usulan' => $usulan->id,
                    'level' => LevelPenolakan::KELURAHAN->value,
                    'alasan' => $validated['alasan'],
                    'catatan' => $validated['catatan'],
                    'ditolak_oleh' => $user->id,
                    'ditolak_pada' => now(),
                ]);

                $usulan->forceFill([
                    'status' => StatusUsulan::DITOLAK_KELURAHAN,
                    'sla_deadline' => null,
                ])->save();

                RiwayatStatus::create([
                    'id_usulan' => $usulan->id,
                    'status_lama' => $statusLama->value,
                    'status_baru' => StatusUsulan::DITOLAK_KELURAHAN->value,
                    'aktor' => $user->id,
                    'waktu' => now(),
                    'catatan' => "Ditolak kelurahan: {$validated['alasan']}",
                ]);
            });
        } catch (\Throwable $e) {
            return back()->withErrors(['tolak' => 'Gagal menolak: ' . $e->getMessage()]);
        }

        return redirect()->route('operator.kelurahan.antrean')
            ->with('sukses', 'Usulan ditolak.');
    }
}