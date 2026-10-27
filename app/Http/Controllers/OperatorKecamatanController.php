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
use App\Enums\JenisPermintaanKonsep;
use App\Enums\StatusPermintaanKonsep;
use App\Models\KonsepKelurahan;
use App\Models\KonsepPermintaanPerbaikan;
use App\Enums\StatusKonsep;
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
            abort(403, 'Anda tidak memiliki wilayah ' . label_wilayah_lower() . ' yang valid.');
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

        // Validasi: kriteria harus milik item yang dipilih
        if ($request->input('mode') === 'kriteria') {
            $item = ItemKamusUsulan::findOrFail($request->input('id_item_kamus'));
            $kriteria = ItemKriteriaKewenangan::findOrFail($request->input('id_kriteria'));

            if ((int) $kriteria->id_item !== (int) $item->id) {
                return back()->withErrors([
                    'putuskan' => 'Kriteria yang dipilih tidak sesuai dengan item kamus. Silakan pilih ulang kriteria.',
                ])->withInput();
            }
        }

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
                            'Di level '. label_wilayah() .' , kewenangan harus level '. label_wilayah_upper() .' , SKPD, atau Kabupaten/Kota.'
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
                    'catatan' => "Ditolak " . label_wilayah() . ": {$validated['alasan']}",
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
                    "Ditolak " . label_wilayah_lower() . ": {$validated['catatan']}",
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

    public function konsep(Request $request)
    {
        $user = $request->user();
        $idKelurahan = $this->idKelurahanDiKecamatan($user);

        if (empty($idKelurahan)) {
            abort(403, 'Anda tidak memiliki wilayah kecamatan yang valid.');
        }

        $konsep = KonsepKelurahan::with(['wilayah', 'kampung', 'permintaanPerbaikan'])
            ->whereIn('id_wilayah', $idKelurahan)
            ->where('tahun_siklus', 2027)
            ->get()
            ->sortBy(fn ($k) => $k->wilayah?->nama);

        return view('operator.kecamatan.konsep', compact('konsep'));
    }

    public function konsepDetail(Request $request, int $id)
    {
        $user = $request->user();
        $idKelurahan = $this->idKelurahanDiKecamatan($user);

        $konsep = KonsepKelurahan::with([
            'wilayah.induk',
            'kampung',
            'permintaanPerbaikan.peminta',
            'permintaanPerbaikan.penanggap',
            'permintaanPerbaikan.verifikator',
        ])
            ->whereIn('id_wilayah', $idKelurahan)
            ->findOrFail($id);

        $permintaanAktif = $konsep->permintaanPerbaikan
            ->whereIn('status', [
                StatusPermintaanKonsep::MENUNGGU,
                StatusPermintaanKonsep::SEDANG_DIPERBAIKI,
            ])
            ->first();

        $permintaanMenungguVerifikasi = $konsep->permintaanPerbaikan
            ->where('status', StatusPermintaanKonsep::DIPERBAIKI)
            ->first();

        $bolehMintaPerbaikan = $konsep->status === \App\Enums\StatusKonsep::DISEPAKATI_FORUM
            && ! $permintaanAktif
            && ! $permintaanMenungguVerifikasi;

        $bolehVerifikasiKecamatan = $konsep->status === \App\Enums\StatusKonsep::DISEPAKATI_FORUM
            && ! $permintaanAktif
            && ! $permintaanMenungguVerifikasi;

        return view('operator.kecamatan.konsep-detail', compact(
            'konsep',
            'permintaanAktif',
            'permintaanMenungguVerifikasi',
            'bolehMintaPerbaikan',
            'bolehVerifikasiKecamatan'
        ));
    }

    public function mintaPerbaikan(Request $request, int $id)
    {
        $user = $request->user();
        $idKelurahan = $this->idKelurahanDiKecamatan($user);
        $konsep = KonsepKelurahan::whereIn('id_wilayah', $idKelurahan)->findOrFail($id);

        if ($konsep->status !== \App\Enums\StatusKonsep::DISEPAKATI_FORUM) {
            $pesan = match ($konsep->status) {
                \App\Enums\StatusKonsep::DRAFT => 'Konsep masih dalam status Draft. ' . label_kelurahan() . ' harus menyelesaikan dan menyepakati di forum dulu.',
                \App\Enums\StatusKonsep::DIVERIFIKASI_KECAMATAN => 'Konsep sudah diverifikasi ' . label_wilayah_lower() . '. Perubahan lewat jalur Bappeda atau darurat.',
                \App\Enums\StatusKonsep::DIVERIFIKASI_BAPPEDA => 'Konsep sudah final (diverifikasi Bappeda). Perubahan hanya bisa lewat jalur darurat Bappeda.',
                \App\Enums\StatusKonsep::DITOLAK => 'Konsep ditolak. ' . label_kelurahan() . ' harus merevisi hingga disepakati forum dulu.',
                default => 'Konsep tidak dalam status yang bisa dimintakan perbaikan.',
            };
            return back()->withErrors(['permintaan' => $pesan]);
        }

        $validated = $request->validate([
            'jenis' => 'required|in:TEMA,KAMPUNG,LOKASI,LAINNYA',
            'id_konsep_kampung' => 'nullable|exists:konsep_kampung,id',
            'alasan' => 'required|string|min:10|max:1000',
            'saran' => 'nullable|string|max:1000',
        ]);

        $adaAktif = $konsep->permintaanPerbaikan()
            ->whereIn('status', [
                StatusPermintaanKonsep::MENUNGGU,
                StatusPermintaanKonsep::SEDANG_DIPERBAIKI,
                StatusPermintaanKonsep::DIPERBAIKI,
            ])
            ->exists();

        if ($adaAktif) {
            return back()->withErrors([
                'permintaan' => 'Sudah ada permintaan perbaikan yang sedang berjalan.',
            ]);
        }

        KonsepPermintaanPerbaikan::create([
            'id_konsep_kelurahan' => $konsep->id,
            'id_konsep_kampung' => $validated['id_konsep_kampung'] ?? null,
            'jenis' => $validated['jenis'],
            'asal_permintaan' => 'KECAMATAN',
            'alasan' => $validated['alasan'],
            'saran' => $validated['saran'] ?? null,
            'diminta_oleh' => $user->id,
            'diminta_pada' => now(),
            'status' => StatusPermintaanKonsep::MENUNGGU->value,
        ]);

        try {
            $operatorKelurahan = \App\Models\User::where('role', 'OP_KELURAHAN')
                ->where('id_wilayah', $konsep->id_wilayah)
                ->where('aktif', true)
                ->get();

            foreach ($operatorKelurahan as $op) {
                \App\Models\Notifikasi::create([
                    'id_user' => $op->id,
                    'id_usulan' => null,
                    'jenis' => 'KONSEP_PERMINTAAN_PERBAIKAN',
                    'pesan' => "Kecamatan minta perbaikan konsep: {$validated['alasan']}",
                    'url' => route('operator.kelurahan.konsep'),
                    'kanal' => 'IN_APP',
                    'terkirim_pada' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            \Log::warning('Gagal kirim notifikasi', ['error' => $e->getMessage()]);
        }

        return redirect()->route('operator.kecamatan.konsep.detail', $id)
            ->with('sukses', 'Permintaan perbaikan terkirim ke kelurahan.');
    }

    public function verifikasiPermintaan(Request $request, int $id)
    {
        $user = $request->user();
        $idKelurahan = $this->idKelurahanDiKecamatan($user);

        $permintaan = KonsepPermintaanPerbaikan::whereHas('konsepKelurahan', function ($q) use ($idKelurahan) {
            $q->whereIn('id_wilayah', $idKelurahan);
        })->findOrFail($id);

        if ($permintaan->status !== StatusPermintaanKonsep::DIPERBAIKI) {
            return back()->withErrors([
                'verifikasi' => 'Permintaan tidak dalam status menunggu verifikasi.',
            ]);
        }

        $validated = $request->validate([
            'catatan_verifikasi' => 'nullable|string|max:1000',
        ]);

        $permintaan->forceFill([
            'status' => StatusPermintaanKonsep::SELESAI->value,
            'diverifikasi_oleh' => $user->id,
            'diverifikasi_pada' => now(),
            'catatan_verifikasi' => $validated['catatan_verifikasi'] ?? null,
        ])->save();

        // Notifikasi ke Bappeda kalau permintaan ini asalnya dari Bappeda
        if ($permintaan->asal_permintaan === 'BAPPEDA') {
            try {
                $operatorBappeda = \App\Models\User::where('role', 'BAPPEDA')
                    ->where('aktif', true)
                    ->get();

                foreach ($operatorBappeda as $op) {
                    \App\Models\Notifikasi::create([
                        'id_user' => $op->id,
                        'id_usulan' => null,
                        'jenis' => 'KONSEP_PERBAIKAN_BAPPEDA_SELESAI',
                        'pesan' => "Perbaikan konsep " . label_kelurahan_lower() . " {$permintaan->konsepKelurahan?->wilayah?->nama} sudah diverifikasi " . label_wilayah_lower() . ". Siap diverifikasi final.",
                        'url' => route('operator.bappeda.konsep.detail', $permintaan->id_konsep_kelurahan),
                        'kanal' => 'IN_APP',
                        'terkirim_pada' => now(),
                    ]);
                }
            } catch (\Throwable $e) {
                \Log::warning('Gagal kirim notifikasi ke Bappeda', ['error' => $e->getMessage()]);
            }
        }

        try {
            $operatorKelurahan = \App\Models\User::where('role', 'OP_KELURAHAN')
                ->where('id_wilayah', $permintaan->konsepKelurahan?->id_wilayah)
                ->where('aktif', true)
                ->get();

            foreach ($operatorKelurahan as $op) {
                \App\Models\Notifikasi::create([
                    'id_user' => $op->id,
                    'id_usulan' => null,
                    'jenis' => 'KONSEP_PERBAIKAN_TERVERIFIKASI',
                    'pesan' => label_kelurahan() . ' dimohon menindaklanjuti permintaan perbaikan konsep usulan.',
                    'url' => route('operator.kelurahan.konsep'),
                    'kanal' => 'IN_APP',
                    'terkirim_pada' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            \Log::warning('Gagal kirim notifikasi verifikasi', ['error' => $e->getMessage()]);
        }

        return redirect()->route('operator.kecamatan.konsep.detail', $permintaan->id_konsep_kelurahan)
            ->with('sukses', 'Perbaikan konsep telah diverifikasi dan ditutup.');
    }

    public function verifikasiKonsep(Request $request, int $id)
    {
        $user = $request->user();
        $idKelurahan = $this->idKelurahanDiKecamatan($user);
        $konsep = KonsepKelurahan::whereIn('id_wilayah', $idKelurahan)->findOrFail($id);

        // Validasi: hanya bisa dari status DISEPAKATI_FORUM
        if ($konsep->status !== \App\Enums\StatusKonsep::DISEPAKATI_FORUM) {
            return back()->withErrors([
                'verifikasi_konsep' => 'Hanya konsep berstatus Disepakati Forum yang bisa diverifikasi. Saat ini: ' . $konsep->status->label() . '.',
            ]);
        }

        // Validasi: tidak boleh ada permintaan perbaikan aktif
        $adaPermintaanAktif = $konsep->permintaanPerbaikan()
            ->whereIn('status', [
                \App\Enums\StatusPermintaanKonsep::MENUNGGU,
                \App\Enums\StatusPermintaanKonsep::SEDANG_DIPERBAIKI,
                \App\Enums\StatusPermintaanKonsep::DIPERBAIKI,
            ])
            ->exists();

        if ($adaPermintaanAktif) {
            return back()->withErrors([
                'verifikasi_konsep' => 'Masih ada permintaan perbaikan yang berjalan. Selesaikan dulu sebelum verifikasi.',
            ]);
        }

        $validated = $request->validate([
            'catatan_verifikasi_kecamatan' => 'nullable|string|max:1000',
        ]);

        $statusLama = $konsep->status;

        DB::transaction(function () use ($konsep, $validated, $user, $statusLama) {
            $konsep->forceFill([
                'status' => \App\Enums\StatusKonsep::DIVERIFIKASI_KECAMATAN->value,
                'diverifikasi_kecamatan_oleh' => $user->id,
                'diverifikasi_kecamatan_pada' => now(),
                'catatan_verifikasi_kecamatan' => $validated['catatan_verifikasi_kecamatan'] ?? null,
            ])->save();

            // Audit
            app(\App\Services\AuditService::class)->log(
                \App\Enums\JenisAksi::VERIFIKASI,
                \App\Enums\EntitasAudit::KONFIGURASI_SIKLUS ?? \App\Enums\EntitasAudit::USULAN,
                $konsep->id,
                ['status' => $statusLama->value],
                [
                    'status' => \App\Enums\StatusKonsep::DIVERIFIKASI_KECAMATAN->value,
                    'diverifikasi_oleh' => $user->id,
                ],
                "Konsep " . label_kelurahan_lower() . " diverifikasi " . label_wilayah_lower() . " untuk diteruskan ke Bappeda",
            );

            // Notifikasi ke semua operator Bappeda
            try {
                $operatorBappeda = \App\Models\User::where('role', 'BAPPEDA')
                    ->where('aktif', true)
                    ->get();

                foreach ($operatorBappeda as $op) {
                    \App\Models\Notifikasi::create([
                        'id_user' => $op->id,
                        'id_usulan' => null,
                        'jenis' => 'KONSEP_PERLU_VERIFIKASI_BAPPEDA',
                        'pesan' => "Konsep " . label_kelurahan() . " {$konsep->wilayah?->nama} telah diverifikasi " . label_wilayah_lower() . " dan menunggu verifikasi Bappeda.",
                        'url' => route('operator.bappeda.konsep.detail', $konsep->id),
                        'kanal' => 'IN_APP',
                        'terkirim_pada' => now(),
                    ]);
                }
            } catch (\Throwable $e) {
                \Log::warning('Gagal kirim notifikasi ke Bappeda', ['error' => $e->getMessage()]);
            }
        });

        return redirect()->route('operator.kecamatan.konsep.detail', $id)
            ->with('sukses', 'Konsep berhasil diverifikasi dan diteruskan ke Bappeda.');
    }
}