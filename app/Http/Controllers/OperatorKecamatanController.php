<?php

namespace App\Http\Controllers;

use App\Enums\Kewenangan;
use App\Enums\LevelPenolakan;
use App\Enums\StatusUsulan;
use App\Models\ItemKamusUsulan;
use App\Models\ItemKriteriaKewenangan;
use App\Models\Penolakan;
use App\Models\RiwayatStatus;
use App\Models\Skpd;
use App\Models\Usulan;
use App\Models\Wilayah;
use App\Services\KewenanganService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperatorKecamatanController extends Controller
{
    public function __construct(
        private KewenanganService $kewenangan,
    ) {}

    /**
     * Dapatkan daftar ID kelurahan di bawah kecamatan user.
     */
    private function idKelurahanDiKecamatan($user): array
    {
        if (! $user->id_wilayah) {
            return [];
        }

        return Wilayah::where('level', 'KELURAHAN')
            ->where('id_induk', $user->id_wilayah)
            ->pluck('id')
            ->toArray();
    }

    public function antrean(Request $request)
    {
        $user = $request->user();
        $idKelurahan = $this->idKelurahanDiKecamatan($user);

        if (empty($idKelurahan)) {
            abort(403, 'Anda tidak memiliki wilayah kecamatan yang valid.');
        }

        $query = Usulan::with(['warga', 'itemKamus', 'wilayah'])
            ->whereIn('id_wilayah', $idKelurahan)
            ->whereIn('status', [
                StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
                StatusUsulan::DIVERIFIKASI->value,
            ]);

        $tab = $request->query('tab', 'semua');
        if ($tab === 'baru') {
            $query->where('status', StatusUsulan::DITERUSKAN_KE_KECAMATAN->value);
        } elseif ($tab === 'perlu_pencocokan') {
            $query->whereNull('id_item_kamus');
        }

        $usulan = $query->orderBy('sla_deadline')->paginate(20);

        $stats = [
            'masuk' => Usulan::whereIn('id_wilayah', $idKelurahan)
                ->where('status', StatusUsulan::DITERUSKAN_KE_KECAMATAN->value)->count(),
            'hampir_sla' => Usulan::whereIn('id_wilayah', $idKelurahan)
                ->whereNotNull('sla_deadline')
                ->whereBetween('sla_deadline', [now(), now()->addDays(1)])
                ->whereNotIn('status', ['SELESAI', 'DIARSIPKAN', 'LEWAT_SLA'])->count(),
            'lewat_sla' => Usulan::whereIn('id_wilayah', $idKelurahan)
                ->where('status', StatusUsulan::LEWAT_SLA->value)->count(),
            'diteruskan_skpd' => Usulan::whereIn('id_wilayah', $idKelurahan)
                ->where('status', StatusUsulan::DITERUSKAN_KE_SKPD->value)->count(),
        ];

        return view('operator.kecamatan.antrean', compact('usulan', 'stats', 'tab'));
    }

    public function semua(Request $request)
    {
        $user = $request->user();
        $idKelurahan = $this->idKelurahanDiKecamatan($user);

        $usulan = Usulan::with(['warga', 'itemKamus', 'wilayah'])
            ->whereIn('id_wilayah', $idKelurahan)
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('operator.kecamatan.semua', compact('usulan'));
    }

    public function detail(Request $request, int $id)
    {
        $user = $request->user();
        $idKelurahan = $this->idKelurahanDiKecamatan($user);

        $usulan = Usulan::with([
            'warga', 'itemKamus.kategori', 'wilayah.induk',
            'rekomendasiAi.itemKamus.kategori',
            'keputusanKewenangan.kriteria',
            'riwayatStatus',
            'penerusanSkpd.skpd',
            'penolakan',
        ])
            ->whereIn('id_wilayah', $idKelurahan)
            ->findOrFail($id);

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
            StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
            StatusUsulan::DIVERIFIKASI->value,
        ]);

        $canTarik = $usulan->status === StatusUsulan::KEWENANGAN_KELURAHAN;

        return view('operator.kecamatan.detail', compact(
            'usulan', 'allItems', 'kriteriaByItem', 'allSkpd', 'canProcess', 'canTarik'
        ));
    }

    public function putuskan(Request $request, int $id)
    {
        $user = $request->user();
        $idKelurahan = $this->idKelurahanDiKecamatan($user);
        $usulan = Usulan::whereIn('id_wilayah', $idKelurahan)->findOrFail($id);

        if (! in_array($usulan->status->value, [
            StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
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
            $rules['kewenangan_manual'] = 'required|in:KECAMATAN,SKPD,KOTA';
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

                    if ($kriteria->kewenangan_hasil === Kewenangan::KELURAHAN) {
                        throw new \InvalidArgumentException(
                            'Di level kecamatan, kewenangan harus KECAMATAN, SKPD, atau KOTA.'
                        );
                    }

                    $this->kewenangan->putuskanBerdasarkanKriteria(
                        $usulan->fresh(),
                        $kriteria,
                        $user,
                        $validated['catatan'] ?? null,
                        'KECAMATAN',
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
                        'KECAMATAN',
                    );
                }
            });
        } catch (\Throwable $e) {
            \Log::error('Gagal putuskan kewenangan kecamatan', [
                'usulan_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return back()->withErrors(['putuskan' => 'Gagal memproses: ' . $e->getMessage()])->withInput();
        }

        return redirect()->route('operator.kecamatan.detail', $id)
            ->with('sukses', 'Usulan berhasil diputuskan.');
    }

    public function tolak(Request $request, int $id)
    {
        $user = $request->user();
        $idKelurahan = $this->idKelurahanDiKecamatan($user);
        $usulan = Usulan::whereIn('id_wilayah', $idKelurahan)->findOrFail($id);

        if (! in_array($usulan->status->value, [
            StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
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
                    'level' => LevelPenolakan::KECAMATAN->value,
                    'alasan' => $validated['alasan'],
                    'catatan' => $validated['catatan'],
                    'ditolak_oleh' => $user->id,
                    'ditolak_pada' => now(),
                ]);

                $usulan->forceFill([
                    'status' => StatusUsulan::DITOLAK_KECAMATAN,
                    'sla_deadline' => null,
                ])->save();

                RiwayatStatus::create([
                    'id_usulan' => $usulan->id,
                    'status_lama' => $statusLama->value,
                    'status_baru' => StatusUsulan::DITOLAK_KECAMATAN->value,
                    'aktor' => $user->id,
                    'waktu' => now(),
                    'catatan' => "Ditolak kecamatan: {$validated['alasan']}",
                ]);

                // TAMBAHAN: audit log
                app(\App\Services\AuditService::class)->log(
                    \App\Enums\JenisAksi::TOLAK,
                    \App\Enums\EntitasAudit::USULAN,
                    $usulan->id,
                    ['status' => $statusLama->value],
                    [
                        'status' => StatusUsulan::DITOLAK_KECAMATAN->value,
                        'alasan' => $validated['alasan'],
                    ],
                    "Ditolak kecamatan: {$validated['catatan']}",
                );
            });
        } catch (\Throwable $e) {
            return back()->withErrors(['tolak' => 'Gagal menolak: ' . $e->getMessage()]);
        }

        return redirect()->route('operator.kecamatan.antrean')
            ->with('sukses', 'Usulan ditolak.');
    }

    public function tarik(Request $request, int $id)
    {
        $user = $request->user();
        $idKelurahan = $this->idKelurahanDiKecamatan($user);
        $usulan = Usulan::whereIn('id_wilayah', $idKelurahan)->findOrFail($id);

        $validated = $request->validate([
            'alasan' => 'required|string|max:500',
        ]);

        try {
            $this->kewenangan->tarikDariKelurahan($usulan, $user, $validated['alasan']);
        } catch (\Throwable $e) {
            return back()->withErrors(['tarik' => 'Gagal menarik: ' . $e->getMessage()]);
        }

        return redirect()->route('operator.kecamatan.detail', $id)
            ->with('sukses', 'Usulan berhasil ditarik dari kelurahan.');
    }
}