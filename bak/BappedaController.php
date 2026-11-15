<?php

namespace App\Http\Controllers;

use App\Enums\StatusKonsep;
use App\Enums\StatusPermintaanKonsep;
use App\Enums\JenisPermintaanKonsep;
use App\Models\KonsepKelurahan;
use App\Models\KonsepPermintaanPerbaikan;
use App\Models\Notifikasi;
use App\Enums\JenisNotifikasi;
use App\Models\User;
use App\Models\Wilayah;
use App\Models\BuktiDukung;
use App\Services\BuktiDukungService;
use App\Enums\StatusVerifikasiBukti;
use App\Services\RekapService;
use App\Models\RekapKota;
use App\Models\Usulan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BappedaController extends Controller
{
    public function __construct(
        private BuktiDukungService $buktiSvc,
        private \App\Services\PenerusanService $penerusanSvc,
        private \App\Services\NotifikasiService $notifikasiService,
        private RekapService $rekapSvc,
    ) {}

    /**
     * Helper untuk mendapatkan ID wilayah yang diampu.
     * Return null jika user adalah Koordinator atau bukan BAPPEDA.
     */
    private function getFilteredWilayahIds()
    {
        $user = auth()->user();
        if ($user->role === \App\Enums\Role::BAPPEDA && !$user->isKoordinatorBappeda()) {
            return $user->kelurahanDiampu->pluck('id')->toArray();
        }
        return null; 
    }
    
    /**
     * List konsep DIVERIFIKASI_KECAMATAN yang menunggu verifikasi.
     */
    public function konsep(Request $request)
    {
        $tab = $request->query('tab', 'perlu_verifikasi');
        $allowedWilayah = $this->getFilteredWilayahIds();

        $query = KonsepKelurahan::with([
            'wilayah.induk',
            'kampung',
            'verifikatorKecamatan',
            'permintaanPerbaikan',
            ])
            ->where('tahun_siklus', tahun_siklus_aktif());

        if ($allowedWilayah !== null) {
            if (empty($allowedWilayah)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('id_wilayah', $allowedWilayah);
            }
        }

        if ($tab === 'perlu_verifikasi') {
            $query->where(function($q) {
                $q->where('status', StatusKonsep::DIVERIFIKASI_KECAMATAN->value)
                  ->orWhere(function($sub) {
                      $sub->where('status', StatusKonsep::DIVERIFIKASI_BAPPEDA->value)
                          ->whereHas('permintaanPerbaikan', function($pr) {
                              $pr->where('status', \App\Enums\StatusPermintaanKonsep::SELESAI->value)
                                 ->whereColumn('diverifikasi_pada', '>', 'konsep_kelurahan.diverifikasi_bappeda_pada');
                          });
                  });
            });
        } elseif ($tab === 'final') {
            $query->where('status', StatusKonsep::DIVERIFIKASI_BAPPEDA->value);
        }

        $konsep = $query
            ->orderByRaw("CASE WHEN status = 'DIVERIFIKASI_KECAMATAN' THEN 0 ELSE 1 END")
            ->orderBy('diverifikasi_kecamatan_pada', 'asc')
            ->paginate(20);

        // Filter Stats
        $stat1 = KonsepKelurahan::where('tahun_siklus', tahun_siklus_aktif())
            ->where(function($q) {
                $q->where('status', StatusKonsep::DIVERIFIKASI_KECAMATAN->value)
                  ->orWhere(function($sub) {
                      $sub->where('status', StatusKonsep::DIVERIFIKASI_BAPPEDA->value)
                          ->whereHas('permintaanPerbaikan', function($pr) {
                              $pr->where('status', \App\Enums\StatusPermintaanKonsep::SELESAI->value)
                                 ->whereColumn('diverifikasi_pada', '>', 'konsep_kelurahan.diverifikasi_bappeda_pada');
                          });
                  });
            });
        $stat2 = KonsepKelurahan::where('tahun_siklus', tahun_siklus_aktif())->where('status', StatusKonsep::DIVERIFIKASI_BAPPEDA->value);
        $stat3 = KonsepPermintaanPerbaikan::whereHas('konsepKelurahan', fn($q) => $q->where('tahun_siklus', tahun_siklus_aktif()))
            ->where('asal_permintaan', 'BAPPEDA')->whereIn('status', ['MENUNGGU', 'SEDANG_DIPERBAIKI', 'DIPERBAIKI']);

        if ($allowedWilayah !== null) {
            if (empty($allowedWilayah)) {
                $stat1->whereRaw('1 = 0'); $stat2->whereRaw('1 = 0'); $stat3->whereRaw('1 = 0');
            } else {
                $stat1->whereIn('id_wilayah', $allowedWilayah);
                $stat2->whereIn('id_wilayah', $allowedWilayah);
                $stat3->whereHas('konsepKelurahan', fn($q) => $q->whereIn('id_wilayah', $allowedWilayah));
            }
        }

        $stats = [
            'perlu_verifikasi' => $stat1->count(),
            'final' => $stat2->count(),
            'perbaikan_aktif' => $stat3->count(),
        ];

        // ✅ TAMBAHKAN INI: Hitung total semua status (untuk tab "Semua")
        $statSemua = KonsepKelurahan::where('tahun_siklus', tahun_siklus_aktif());
        if ($allowedWilayah !== null) {
            if (empty($allowedWilayah)) {
                $statSemua->whereRaw('1 = 0');
            } else {
                $statSemua->whereIn('id_wilayah', $allowedWilayah);
            }
        }
        $totalSemua = $statSemua->count();

        return view('operator.bappeda.konsep.index', compact('konsep', 'stats', 'tab', 'totalSemua'));
    }

    /**
     * Detail konsep + aksi verifikasi final / minta perbaikan.
     */
    public function konsepDetail(int $id)
    {
        $konsep = KonsepKelurahan::with([
            'wilayah.induk',
            'kampung',
            'permintaanPerbaikan.peminta',
            'permintaanPerbaikan.penanggap',
            'permintaanPerbaikan.verifikator',
            'verifikatorKecamatan',
            'verifikatorBappeda',
        ])->findOrFail($id);

        // GUARD: Cek Akses Wilayah
        $allowedWilayah = $this->getFilteredWilayahIds();
        if ($allowedWilayah !== null) {
            if (empty($allowedWilayah) || !in_array($konsep->id_wilayah, $allowedWilayah)) {
                abort(403, 'Anda tidak memiliki akses ke wilayah ini.');
            }
        }

        $permintaanAktif = $konsep->permintaanPerbaikan
            ->whereIn('status', [
                StatusPermintaanKonsep::MENUNGGU,
                StatusPermintaanKonsep::SEDANG_DIPERBAIKI,
                StatusPermintaanKonsep::DIPERBAIKI,
            ])
            ->sortByDesc('diminta_pada')
            ->first();

        $bolehVerifikasiFinal = false;
        $isRevisi = false; // <-- Tambahkan inisialisasi variabel
        
        $latestRequest = $konsep->permintaanPerbaikan->sortByDesc('diminta_pada')->first();

        if ($permintaanAktif) {
            $bolehVerifikasiFinal = $permintaanAktif->status === StatusPermintaanKonsep::DIPERBAIKI;
            $isRevisi = $bolehVerifikasiFinal; // <-- Set true jika ini murni revisi aktif
        } else {
            if ($konsep->status === StatusKonsep::DIVERIFIKASI_KECAMATAN) {
                $bolehVerifikasiFinal = true;
            } elseif ($konsep->status === StatusKonsep::DIVERIFIKASI_BAPPEDA) {
                if ($latestRequest && $latestRequest->status === StatusPermintaanKonsep::SELESAI) {
                    $waktuVerifKecamatan = $latestRequest->diverifikasi_pada ?? $latestRequest->selesai_pada;
                    $waktuVerifBappeda = $konsep->diverifikasi_bappeda_pada;
                    
                    if ($waktuVerifKecamatan && (!$waktuVerifBappeda || $waktuVerifKecamatan->gt($waktuVerifBappeda))) {
                        $bolehVerifikasiFinal = true;
                        $isRevisi = true; // <-- Set true jika ini adalah revisi yang sudah selesai di Kecamatan
                    }
                }
            }
        }

        $bolehMintaPerbaikan = in_array($konsep->status, [
            StatusKonsep::DIVERIFIKASI_KECAMATAN,
            StatusKonsep::DIVERIFIKASI_BAPPEDA
        ]) && ! $permintaanAktif;

        return view('operator.bappeda.konsep.show', compact(
            'konsep',
            'permintaanAktif',
            'bolehVerifikasiFinal',
            'bolehMintaPerbaikan',
            'isRevisi' // <-- Kirim variabel ke view
        ));
    }

    /**
     * Verifikasi final: DIVERIFIKASI_KECAMATAN → DIVERIFIKASI_BAPPEDA.
     */
    public function verifikasiFinal(Request $request, int $id)
    {
        $user = $request->user();
        $konsep = KonsepKelurahan::findOrFail($id);

        $validStatuses = [StatusKonsep::DIVERIFIKASI_KECAMATAN, StatusKonsep::DIVERIFIKASI_BAPPEDA];
        if (!in_array($konsep->status, $validStatuses)) {
            return back()->withErrors(['verifikasi_final' => 'Status konsep tidak valid.']);
        }

        $permintaanAktif = $konsep->permintaanPerbaikan()
            ->whereIn('status', ['MENUNGGU', 'SEDANG_DIPERBAIKI', 'DIPERBAIKI'])
            ->latest('diminta_pada')
            ->first();

        if ($permintaanAktif && $permintaanAktif->status !== StatusPermintaanKonsep::DIPERBAIKI) {
            return back()->withErrors([
                'verifikasi_final' => 'Masih ada permintaan perbaikan yang belum selesai dikerjakan.',
            ]);
        }

        $validated = $request->validate([
            'catatan_verifikasi' => 'nullable|string|max:1000',
        ]);

        $statusLama = $konsep->status;

        DB::transaction(function () use ($konsep, $permintaanAktif, $validated, $user, $statusLama) {
            // 1. Tutup permintaan perbaikan jika ada
            if ($permintaanAktif) {
                $permintaanAktif->forceFill([
                    'status' => StatusPermintaanKonsep::SELESAI->value,
                    'diverifikasi_oleh' => $user->id,
                    'diverifikasi_pada' => now(),
                ])->save();
            }

            // 2. Kunci konsep kembali ke Final
            $konsep->forceFill([
                'status' => StatusKonsep::DIVERIFIKASI_BAPPEDA->value,
                'diverifikasi_bappeda_oleh' => $user->id,
                'diverifikasi_bappeda_pada' => now(),
                'catatan_verifikasi' => $validated['catatan_verifikasi'] ?? $konsep->catatan_verifikasi,
            ])->save();

            // 3. Audit
            app(\App\Services\AuditService::class)->log(
                \App\Enums\JenisAksi::VERIFIKASI,
                \App\Enums\EntitasAudit::USULAN,
                $konsep->id,
                ['status' => $statusLama->value],
                ['status' => StatusKonsep::DIVERIFIKASI_BAPPEDA->value],
                'Konsep final (atau perbaikan diterima) oleh Bappeda',
            );

            // 4. Notifikasi ke Kelurahan & Kecamatan
            $isRevisi = $permintaanAktif !== null;
            $pesanKelurahan = $isRevisi 
                ? "Perbaikan Konsep " . label_kelurahan_lower() . " {$konsep->wilayah?->nama} telah DITERIMA oleh Bappeda. Proses selesai."
                : "Konsep " . label_kelurahan_lower() . " {$konsep->wilayah?->nama} telah diverifikasi final oleh Bappeda.";
            
            $this->kirimNotifikasiKonsep(
                $konsep,
                'KONSEP_VERIFIKASI_FINAL',
                $pesanKelurahan,
                "Konsep " . label_kelurahan_lower() . " {$konsep->wilayah?->nama} telah final (diverifikasi Bappeda).",
                route('operator.kelurahan.konsep'),
                route('operator.kecamatan.konsep.detail', $konsep->id),
            );
        });

        return redirect()->route('operator.bappeda.konsep.detail', $id)
            ->with('sukses', 'Konsep berhasil diverifikasi final.');
    }

    /**
     * Minta perbaikan dari Bappeda (kembali ke kecamatan/kelurahan).
     */
    public function mintaPerbaikan(Request $request, int $id)
    {
        $user = $request->user();
        $konsep = KonsepKelurahan::findOrFail($id);

        if (!in_array($konsep->status, [StatusKonsep::DIVERIFIKASI_KECAMATAN, StatusKonsep::DIVERIFIKASI_BAPPEDA])) {
            return back()->withErrors([
                'minta_perbaikan' => 'Hanya konsep berstatus Diverifikasi ' . label_wilayah() . ' atau Diverifikasi Bappeda yang bisa dimintakan perbaikan.',
            ]);
        }

        $adaPermintaanAktif = $konsep->permintaanPerbaikan()
            ->whereIn('status', ['MENUNGGU', 'SEDANG_DIPERBAIKI', 'DIPERBAIKI'])
            ->exists();

        if ($adaPermintaanAktif) {
            return back()->withErrors([
                'minta_perbaikan' => 'Sudah ada permintaan perbaikan aktif. Tunggu diselesaikan dulu.',
            ]);
        }

        $validated = $request->validate([
            'jenis' => 'required|in:TEMA,KAMPUNG,LOKASI,LAINNYA',
            'id_konsep_kampung' => 'nullable|exists:konsep_kampung,id',
            'alasan' => 'required|string|min:10|max:1000',
            'saran' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($konsep, $validated, $user) {
            KonsepPermintaanPerbaikan::create([
                'id_konsep_kelurahan' => $konsep->id,
                'id_konsep_kampung' => $validated['id_konsep_kampung'] ?? null,
                'jenis' => $validated['jenis'],
                'asal_permintaan' => 'BAPPEDA',
                'alasan' => $validated['alasan'],
                'saran' => $validated['saran'] ?? null,
                'diminta_oleh' => $user->id,
                'diminta_pada' => now(),
                'status' => StatusPermintaanKonsep::MENUNGGU->value,
            ]);

            $this->kirimNotifikasiKonsep(
                $konsep,
                'KONSEP_PERMINTAAN_PERBAIKAN_BAPPEDA',
                // Pesan untuk KELURAHAN — action oriented
                 "BAPPEDA: Konsep usulan perlu diperbaiki. Mohon ditindaklanjuti.",
                // Pesan untuk KECAMATAN — mengetahui & koordinasi, BUKAN verifikasi
                "Mohon dikoordinasikan perbaikan konsep usulan " . label_kelurahan() . " {$konsep->wilayah?->nama}.",
                route('operator.kelurahan.konsep'),
                route('operator.kecamatan.konsep.detail', $konsep->id),
            );
        });

        return redirect()->route('operator.bappeda.konsep.detail', $id)
            ->with('sukses', 'Permintaan perbaikan terkirim ke ' . label_wilayah_lower() . ' dan ' . label_kelurahan_lower() . '.');
    }

    /**
     * Helper: kirim notifikasi ke operator kecamatan & kelurahan di wilayah konsep.
     */
    private function kirimNotifikasiKonsep(
        KonsepKelurahan $konsep,
        string $jenis,
        string $pesanKelurahan,
        string $pesanKecamatan,
        ?string $urlKelurahan = null,
        ?string $urlKecamatan = null,
    ): void {
        try {
            $idKecamatan = $konsep->wilayah?->id_induk;
            $idKelurahan = $konsep->id_wilayah;

            // 1. Kirim ke operator kelurahan — dengan redaksi tindak lanjut
            $operatorKelurahan = User::where('role', 'OP_KELURAHAN')
                ->where('id_wilayah', $idKelurahan)
                ->where('aktif', true)
                ->get();

            foreach ($operatorKelurahan as $op) {
                Notifikasi::create([
                    'id_user' => $op->id,
                    'id_usulan' => null,
                    'jenis' => $jenis,
                    'pesan' => $pesanKelurahan,
                    'url' => $urlKelurahan,
                    'kanal' => 'IN_APP',
                    'terkirim_pada' => now(),
                ]);
            }

            // 2. Kirim ke operator kecamatan — dengan redaksi "mengetahui & koordinasi"
            if ($idKecamatan) {
                $operatorKecamatan = User::where('role', 'OP_KECAMATAN')
                    ->where('id_wilayah', $idKecamatan)
                    ->where('aktif', true)
                    ->get();

                foreach ($operatorKecamatan as $op) {
                    Notifikasi::create([
                        'id_user' => $op->id,
                        'id_usulan' => null,
                        'jenis' => $jenis,
                        'pesan' => $pesanKecamatan,
                        'url' => $urlKecamatan,
                        'kanal' => 'IN_APP',
                        'terkirim_pada' => now(),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('Gagal kirim notifikasi konsep dari Bappeda', [
                'jenis' => $jenis,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Antrean verifikasi bukti dukung.
     */
    public function verifikasiBukti(Request $request)
    {
        $tab = $request->query('tab', 'menunggu');
        $allowedWilayah = $this->getFilteredWilayahIds();

        $query = BuktiDukung::with([
            'penerusan.usulan.wilayah.induk',
            'penerusan.usulan.itemKamus.kategori',
            'penerusan.skpd',
            'uploader',
        ]);

        if ($allowedWilayah !== null) {
            if (empty($allowedWilayah)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereHas('penerusan.usulan', fn($q) => $q->whereIn('id_wilayah', $allowedWilayah));
            }
        }

        if ($tab === 'menunggu') {
            $query->where('status_verifikasi', StatusVerifikasiBukti::MENUNGGU->value);
        } elseif ($tab === 'valid') {
            $query->where('status_verifikasi', StatusVerifikasiBukti::VALID->value);
        } elseif ($tab === 'perbaikan') {
            $query->where('status_verifikasi', StatusVerifikasiBukti::PERLU_PERBAIKAN->value);
        } elseif ($tab === 'tidak_valid') {
            $query->where('status_verifikasi', StatusVerifikasiBukti::TIDAK_VALID->value);
        }

        $bukti = $query->orderBy('uploaded_at')->paginate(20);

        $statsBase = BuktiDukung::query();
        if ($allowedWilayah !== null) {
            if (empty($allowedWilayah)) {
                $statsBase->whereRaw('1 = 0');
            } else {
                $statsBase->whereHas('penerusan.usulan', fn($q) => $q->whereIn('id_wilayah', $allowedWilayah));
            }
        }

        $stats = [
            'menunggu' => (clone $statsBase)->where('status_verifikasi', StatusVerifikasiBukti::MENUNGGU->value)->count(),
            'valid' => (clone $statsBase)->where('status_verifikasi', StatusVerifikasiBukti::VALID->value)->count(),
            'perbaikan' => (clone $statsBase)->where('status_verifikasi', StatusVerifikasiBukti::PERLU_PERBAIKAN->value)->count(),
            'tidak_valid' => (clone $statsBase)->where('status_verifikasi', StatusVerifikasiBukti::TIDAK_VALID->value)->count(),
        ];

        return view('operator.bappeda.verifikasi-bukti.index', compact('bukti', 'stats', 'tab'));
    }

    /**
     * Proses verifikasi bukti dukung.
     */
    public function prosesVerifikasiBukti(Request $request, int $id)
    {
        $user = $request->user();
        $bukti = BuktiDukung::findOrFail($id);

        $validated = $request->validate([
            'hasil' => 'required|in:VALID,PERLU_PERBAIKAN,TIDAK_VALID',
            'catatan' => 'nullable|string|max:1000',
        ]);

        // Catatan wajib untuk PERLU_PERBAIKAN & TIDAK_VALID
        if (in_array($validated['hasil'], ['PERLU_PERBAIKAN', 'TIDAK_VALID']) && empty($validated['catatan'])) {
            return back()->withErrors(['catatan' => 'Catatan wajib diisi untuk keputusan ini.'])->withInput();
        }

        try {
            match ($validated['hasil']) {
                'VALID' => $this->buktiSvc->verifikasiValid($bukti, $user, $validated['catatan'] ?? null),
                'PERLU_PERBAIKAN' => $this->buktiSvc->verifikasiPerluPerbaikan($bukti, $user, $validated['catatan']),
                'TIDAK_VALID' => $this->buktiSvc->verifikasiTidakValid($bukti, $user, $validated['catatan']),
            };
        } catch (\Throwable $e) {
            \Log::error('Gagal verifikasi bukti', ['id' => $id, 'error' => $e->getMessage()]);
            return back()->withErrors(['verifikasi' => 'Gagal: ' . $e->getMessage()])->withInput();
        }

        $pesan = match ($validated['hasil']) {
            'VALID' => 'Bukti dukung divalidasi. Usulan siap ditandai final.',
            'PERLU_PERBAIKAN' => 'SKPD diminta perbaikan bukti (5 hari kalender).',
            'TIDAK_VALID' => 'Bukti tidak valid. Usulan masuk Rekap Kota (LEWAT_SLA).',
        };

        return redirect()->route('operator.bappeda.verifikasi-bukti')
            ->with('sukses', $pesan);
    }

    /**
     * Antrean verifikasi penolakan SKPD.
     */
    public function verifikasiPenolakan(Request $request)
    {
        $tab = $request->query('tab', 'menunggu');
        $allowedWilayah = $this->getFilteredWilayahIds();

        $query = \App\Models\Penolakan::with([
            'usulan.wilayah.induk',
            'usulan.itemKamus.kategori',
            'usulan.penerusanSkpd.skpd',
            'skpdSaran',
            'penolak',
        ])->where('level', \App\Enums\LevelPenolakan::SKPD->value);

        if ($allowedWilayah !== null) {
            if (empty($allowedWilayah)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereHas('usulan', fn($q) => $q->whereIn('id_wilayah', $allowedWilayah));
            }
        }

        if ($tab === 'menunggu') {
            $query->whereHas('usulan', fn($q) => $q->where('status', \App\Enums\StatusUsulan::DITOLAK_SKPD->value));
        } elseif ($tab === 'selesai') {
            $query->whereHas('usulan', fn($q) => $q->whereNotIn('status', [\App\Enums\StatusUsulan::DITOLAK_SKPD->value]));
        }

        $penolakan = $query->orderBy('ditolak_pada')->paginate(20);

        $statsBase = \App\Models\Penolakan::where('level', 'SKPD');
        if ($allowedWilayah !== null) {
            if (empty($allowedWilayah)) {
                $statsBase->whereRaw('1 = 0');
            } else {
                $statsBase->whereHas('usulan', fn($q) => $q->whereIn('id_wilayah', $allowedWilayah));
            }
        }

        $stats = [
            'menunggu' => (clone $statsBase)->whereHas('usulan', fn($q) => $q->where('status', 'DITOLAK_SKPD'))->count(),
            'selesai' => (clone $statsBase)->whereHas('usulan', fn($q) => $q->where('status', '!=', 'DITOLAK_SKPD'))->count(),
        ];

        return view('operator.bappeda.verifikasi-penolakan.index', compact('penolakan', 'stats', 'tab'));
    }

    /**
     * Proses verifikasi penolakan SKPD.
     */
    public function prosesVerifikasiPenolakan(Request $request, int $id)
    {
        $user = $request->user();
        $penolakan = \App\Models\Penolakan::where('level', 'SKPD')->findOrFail($id);
        $usulan = $penolakan->usulan;

        if ($usulan->status !== \App\Enums\StatusUsulan::DITOLAK_SKPD) {
            return back()->withErrors(['verifikasi' => 'Usulan tidak dalam status DITOLAK_SKPD.']);
        }

        $validated = $request->validate([
            'keputusan' => 'required|in:VALID_RE_ROUTING,VALID_REKAP_KOTA,TIDAK_VALID',
            'catatan_verifikasi' => 'required|string|min:10|max:1000',
        ], [
            'catatan_verifikasi.required' => 'Catatan verifikasi wajib diisi (alasan keputusan).',
            'catatan_verifikasi.min' => 'Catatan minimal 10 karakter.',
        ]);

        $statusLama = $usulan->status;

        try {
            DB::transaction(function () use ($penolakan, $usulan, $validated, $user, $statusLama) {
                $hasil = match ($validated['keputusan']) {
                    'VALID_RE_ROUTING' => $this->handleReRouting($usulan, $penolakan, $user, $validated['catatan_verifikasi']),
                    'VALID_REKAP_KOTA' => $this->handleRekapKota($usulan, $user, $validated['catatan_verifikasi']),
                    'TIDAK_VALID' => $this->handleTidakValid($usulan, $penolakan, $user, $validated['catatan_verifikasi']),
                };

                // Catat verifikasi Bappeda
                \App\Models\VerifikasiBappeda::create([
                    'tenant_id' => $usulan->tenant_id,
                    'id_usulan' => $usulan->id,
                    'id_penerusan' => $penolakan->usulan->penerusanSkpd()->latest('urutan')->first()?->id,
                    'jenis' => \App\Enums\JenisVerifikasiBappeda::PENOLAKAN->value,
                    'sla_deadline' => $usulan->sla_deadline,
                    'hasil' => $hasil['verifikasi_hasil'],
                    'catatan' => $validated['catatan_verifikasi'],
                    'diverifikasi_oleh' => $user->id,
                    'diverifikasi_pada' => now(),
                ]);

                // Audit
                app(\App\Services\AuditService::class)->log(
                    \App\Enums\JenisAksi::VERIFIKASI,
                    \App\Enums\EntitasAudit::USULAN,
                    $usulan->id,
                    ['status' => $statusLama->value],
                    [
                        'status' => $usulan->fresh()->status->value,
                        'keputusan' => $validated['keputusan'],
                        'verifikasi_hasil' => $hasil['verifikasi_hasil'],
                    ],
                    'Verifikasi penolakan SKPD: ' . $validated['keputusan'],
                );

                // Notifikasi
                $this->kirimNotifikasiVerifikasiPenolakan($usulan, $penolakan, $hasil['notif_target'], $hasil['notif_pesan']);
            });
        } catch (\Throwable $e) {
            \Log::error('Gagal verifikasi penolakan', ['id' => $id, 'error' => $e->getMessage()]);
            return back()->withErrors(['verifikasi' => 'Gagal: ' . $e->getMessage()])->withInput();
        }

        $pesan = match ($validated['keputusan']) {
            'VALID_RE_ROUTING' => 'Penolakan valid. Usulan diteruskan ke SKPD pengganti.',
            'VALID_REKAP_KOTA' => 'Penolakan valid. Usulan masuk Rekap Kota.',
            'TIDAK_VALID' => 'Penolakan tidak valid. Usulan dikembalikan ke SKPD asal.',
        };

        return redirect()->route('operator.bappeda.verifikasi-penolakan')
            ->with('sukses', $pesan);
    }

    /**
     * Handle re-routing ke SKPD saran.
     */
    private function handleReRouting($usulan, $penolakan, $user, $catatan): array
    {
        if (! $penolakan->id_skpd_saran) {
            throw new \RuntimeException('SKPD tidak menyertakan saran SKPD pengganti. Tidak bisa re-routing.');
        }

        $skpdSaran = \App\Models\Skpd::find($penolakan->id_skpd_saran);
        if (! $skpdSaran) {
            throw new \RuntimeException('SKPD saran tidak ditemukan.');
        }

        // Update status ke DITERUSKAN_KE_SKPD dulu agar teruskan() valid
        $usulan->forceFill(['status' => \App\Enums\StatusUsulan::DITERUSKAN_KE_SKPD])->save();
        $usulan->refresh();

        // Buat penerusan baru via service
        $this->penerusanSvc->teruskan(
            $usulan,
            $skpdSaran,
            $user,
            'Re-routing dari Bappeda: ' . $catatan,
        );

        return [
            'verifikasi_hasil' => \App\Enums\HasilVerifikasiBappeda::DITERUSKAN->value,
            'notif_target' => 'skpd_saran',
            'notif_pesan' => "Usulan {$usulan->kode_ayo} diteruskan ke {$skpdSaran->nama} oleh Bappeda (re-routing dari penolakan SKPD). Mohon ditanggapi dalam 14 hari.",
        ];
    }

    /**
     * Handle masuk Rekap Kota.
     */
    private function handleRekapKota($usulan, $user, $catatan): array
    {
        $usulan->forceFill([
            'status' => \App\Enums\StatusUsulan::MASUK_REKAP_KOTA,
            'sla_deadline' => null,
        ])->save();

        app(\App\Services\RekapService::class)->tandaiMasukRekap(
            $usulan,
            \App\Enums\AlasanMasukRekap::DITOLAK_SKPD,
            $user,
            $catatan,
        );

        return [
            'verifikasi_hasil' => \App\Enums\HasilVerifikasiBappeda::REKAP_KOTA->value,
            'notif_target' => 'none',
            'notif_pesan' => null,
        ];
    }

    /**
     * Handle tidak valid — kembalikan ke SKPD asal.
     */
    private function handleTidakValid($usulan, $penolakan, $user, $catatan): array
    {
        // Reset penerusan terakhir ke MENUNGGU — timer lanjut sisa (tidak reset)
        $penerusan = $usulan->penerusanSkpd()->orderByDesc('urutan')->first();
        if (! $penerusan) {
            throw new \RuntimeException('Penerusan tidak ditemukan.');
        }

        $penerusan->forceFill([
            'status_tanggapan' => \App\Enums\StatusTanggapan::MENUNGGU->value,
            'tanggal_tanggapan' => null,
            'alasan_penolakan' => null,
            'catatan_penolakan' => null,
            'id_skpd_saran' => null,
        ])->save();

        // Update usulan status kembali ke DITERUSKAN_KE_SKPD
        $usulan->forceFill(['status' => \App\Enums\StatusUsulan::DITERUSKAN_KE_SKPD])->save();

        // Riwayat status
        \App\Models\RiwayatStatus::create([
            'id_usulan' => $usulan->id,
            'status_lama' => \App\Enums\StatusUsulan::DITOLAK_SKPD->value,
            'status_baru' => \App\Enums\StatusUsulan::DITERUSKAN_KE_SKPD->value,
            'aktor' => $user->id,
            'waktu' => now(),
            'catatan' => "Penolakan tidak valid: {$catatan}",
        ]);

        return [
            'verifikasi_hasil' => \App\Enums\HasilVerifikasiBappeda::TIDAK_VALID->value,
            'notif_target' => 'skpd_asal',
            'notif_pesan' => "Penolakan usulan {$usulan->kode_ayo} tidak valid. Mohon ditanggapi ulang (SLA melanjutkan sisa waktu). Catatan Bappeda: {$catatan}",
        ];
    }

    /**
     * Kirim notifikasi sesuai target.
     */
    private function kirimNotifikasiVerifikasiPenolakan($usulan, $penolakan, string $target, ?string $pesan): void
    {
        if (! $pesan) return;

        try {
            if ($target === 'skpd_saran' && $penolakan->id_skpd_saran) {
                $users = \App\Models\User::where('role', 'OP_SKPD')
                    ->where('id_skpd', $penolakan->id_skpd_saran)
                    ->where('aktif', true)
                    ->get();
            } elseif ($target === 'skpd_asal') {
                $penerusan = $usulan->penerusanSkpd()->orderByDesc('urutan')->first();
                $users = $penerusan ? \App\Models\User::where('role', 'OP_SKPD')
                    ->where('id_skpd', $penerusan->id_skpd)
                    ->where('aktif', true)
                    ->get() : collect();
            } else {
                return;
            }

            foreach ($users as $u) {
                \App\Models\Notifikasi::create([
                    'tenant_id' => $usulan->tenant_id,
                    'id_user' => $u->id,
                    'id_usulan' => $usulan->id,
                    'jenis' => 'VERIFIKASI_PENOLAKAN_SKPD',
                    'pesan' => $pesan,
                    'url' => route('operator.skpd.antrean'),
                    'kanal' => 'IN_APP',
                    'terkirim_pada' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            \Log::warning('Gagal kirim notifikasi verifikasi penolakan', ['error' => $e->getMessage()]);
        }
    }
    
    private function kirimNotifPerpanjangan(
        \App\Models\PengajuanPerpanjangan $p,
        string $keputusan
    ): void {
        // Reload relasi fresh — p->penerusan()->first() query ulang ke DB
        // supaya sla_deadline terbaca SETELAH setujuiPerpanjangan() memperbarui
        $penerusan = $p->penerusan()->with(['usulan', 'skpd'])->first();
        $usulan    = $penerusan?->usulan;
    
        if (!$p->pengaju || !$usulan) {
            Log::warning('Notif perpanjangan dilewati: pengaju/usulan kosong', [
                'pengajuan_id' => $p->id,
            ]);
            return;
        }
    
        $data = ['kode_ayo' => $usulan->kode_ayo];
    
        if ($keputusan === 'DISETUJUI') {
            $jenis = JenisNotifikasi::PERPANJANGAN_DISETUJUI;
            $data['sla_hari'] = $this->hitungSisaHari($penerusan->sla_deadline);
        } else {
            $jenis = JenisNotifikasi::PERPANJANGAN_DITOLAK;
            $data['catatan'] = $p->catatan_bappeda ?? '-';
        }
    
        try {
            $this->notifikasiService->kirim(
                jenis:  $jenis,
                user:   $p->pengaju,
                usulan: $usulan,
                data:   $data,
            );
        } catch (\Throwable $e) {
            // Notif tidak boleh menggagalkan keputusan yang sudah tersimpan
            Log::warning('Notif perpanjangan gagal: ' . $e->getMessage(), [
                'pengajuan_id' => $p->id,
                'jenis'        => $jenis->value,
            ]);
        }
    }

    public function verifikasiPerpanjangan(Request $request)
    {
        $status = $request->query('status', 'MENUNGGU');
        $allowedWilayah = $this->getFilteredWilayahIds();

        $query = \App\Models\PengajuanPerpanjangan::with([
            'penerusan.usulan',
            'penerusan.skpd',
            'pengaju',
        ])->latest('diajukan_pada');

        if ($allowedWilayah !== null) {
            if (empty($allowedWilayah)) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereHas('penerusan.usulan', fn($q) => $q->whereIn('id_wilayah', $allowedWilayah));
            }
        }

        match ($status) {
            'MENUNGGU'  => $query->whereNull('disetujui'),
            'DISETUJUI' => $query->where('disetujui', true),
            'DITOLAK'   => $query->where('disetujui', false),
            default     => null,
        };

        $perpanjangan = $query->paginate(15)->withQueryString();

        $countsBase = \App\Models\PengajuanPerpanjangan::query();
        if ($allowedWilayah !== null) {
            if (empty($allowedWilayah)) {
                $countsBase->whereRaw('1 = 0');
            } else {
                $countsBase->whereHas('penerusan.usulan', fn($q) => $q->whereIn('id_wilayah', $allowedWilayah));
            }
        }

        $counts = [
            'menunggu'  => (clone $countsBase)->whereNull('disetujui')->count(),
            'disetujui' => (clone $countsBase)->where('disetujui', true)->count(),
            'ditolak'   => (clone $countsBase)->where('disetujui', false)->count(),
        ];

        $pemutusIds = $perpanjangan->pluck('disetujui_oleh')->filter()->unique()->values();
        $pemutus    = $pemutusIds->isEmpty()
            ? collect()
            : User::whereIn('id', $pemutusIds)->pluck('name', 'id');

        return view('operator.bappeda.verifikasi-perpanjangan.index',
            compact('perpanjangan', 'status', 'counts', 'pemutus'));
    }

    public function prosesVerifikasiPerpanjangan(Request $request, int $id)
    {
        $request->validate([
            'keputusan' => ['required', 'in:DISETUJUI,DITOLAK'],
            'catatan'   => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $pengajuan = \App\Models\PengajuanPerpanjangan::with('penerusan.usulan')->findOrFail($id);

        if ($pengajuan->disetujui !== null) {
            return redirect()->route('operator.bappeda.verifikasi-perpanjangan')
                ->with('error', 'Pengajuan ini sudah diputuskan.');
        }

        try {
            if ($request->keputusan === 'DISETUJUI') {
                $this->penerusanSvc->setujuiPerpanjangan(
                    $pengajuan, $request->user(), $request->catatan
                );
            } else {
                $this->penerusanSvc->tolakPerpanjangan(
                    $pengajuan, $request->user(), $request->catatan
                );
            }

            $this->kirimNotifPerpanjangan($pengajuan->fresh(), $request->keputusan);

            return redirect()->route('operator.bappeda.verifikasi-perpanjangan')
                ->with('sukses', 'Keputusan perpanjangan SLA tersimpan.');
        } catch (\Throwable $e) {
            Log::error('Verifikasi perpanjangan gagal', [
                'pengajuan_id' => $pengajuan->id,
                'error'        => $e->getMessage(),
            ]);
            return redirect()->route('operator.bappeda.verifikasi-perpanjangan')
                ->with('error', 'Gagal: ' . $e->getMessage());
        }
    }
    
    private function hitungSisaHari(?\Carbon\CarbonInterface $deadline): int
    {
        if (!$deadline) {
            return 0;
        }
        return max(0, (int) now()->startOfDay()->diffInDays(
            $deadline->copy()->startOfDay(), false
        ));
    }

    public function rekapKota(Request $request)
    {
        $status = $request->query('status', 'semua');
        $tahunAktif = tahun_siklus_aktif();
        $allowedWilayah = $this->getFilteredWilayahIds();
        
        $filter = ['tahun' => $tahunAktif];
        
        if ($status === 'layak') {
            $filter['status'] = \App\Enums\StatusRekapKota::DIPUTUSKAN->value;
        } elseif ($status === 'belum') {
            $filter['status'] = \App\Enums\StatusRekapKota::BARU->value;
        } elseif ($status === 'dibahas') {
            $filter['status'] = \App\Enums\StatusRekapKota::DIBAHAS->value;
        } elseif ($status === 'ditolak') {
            $filter['status'] = \App\Enums\StatusRekapKota::DITOLAK->value;
        } else {
            // 'semua' menampilkan yang belum diarsipkan
            $filter['exclude_arsip'] = true; 
        }

        $rekapCollection = $this->rekapSvc->getDaftarRekapKota($filter);

        if ($allowedWilayah !== null) {
            if (empty($allowedWilayah)) {
                $rekapCollection = collect();
            } else {
                $rekapCollection = $rekapCollection->filter(fn($item) => $item->usulan && in_array($item->usulan->id_wilayah, $allowedWilayah))->values();
            }
        }
        
        // Statistik
        $baseQuery = \App\Models\RekapKota::whereHas('usulan', function($q) use ($tahunAktif, $allowedWilayah) {
            $q->where('tahun_siklus', $tahunAktif);
            if ($allowedWilayah !== null && !empty($allowedWilayah)) $q->whereIn('id_wilayah', $allowedWilayah);
        });

        $stats = [
            'total_masuk_rekap' => (clone $baseQuery)->where('status', '!=', \App\Enums\StatusRekapKota::DIARSIPKAN->value)->where('status', '!=', \App\Enums\StatusRekapKota::SELESAI->value)->count(),
            'belum_diputuskan' => (clone $baseQuery)->where('status', \App\Enums\StatusRekapKota::BARU->value)->count(),
            'dibahas' => (clone $baseQuery)->where('status', \App\Enums\StatusRekapKota::DIBAHAS->value)->count(),
            'layak_musrenbang' => (clone $baseQuery)->where('status', \App\Enums\StatusRekapKota::DIPUTUSKAN->value)->count(),
            'ditolak' => (clone $baseQuery)->where('status', \App\Enums\StatusRekapKota::DITOLAK->value)->count(),
        ];

        $page = $request->input('page', 1);
        $perPage = 15;
        $rekap = new \Illuminate\Pagination\LengthAwarePaginator(
            $rekapCollection->forPage($page, $perPage),
            $rekapCollection->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('operator.bappeda.rekap-kota.index', compact('rekap', 'status', 'stats'));
    }

    public function simpanCatatanTapd(Request $request, int $id)
    {
        $request->validate(['catatan_tapd' => ['nullable', 'string']]);
        $rekap = RekapKota::findOrFail($id);

        try {
            $catatan = empty(trim($request->catatan_tapd)) ? null : $request->catatan_tapd;

            // ✅ Ubah status ke DIBAHAS
            $rekap->forceFill([
                'alasan_kelayakan' => $catatan, 
                'status' => \App\Enums\StatusRekapKota::DIBAHAS->value, 
            ])->save();

            // Opsional: Notif ke Warga bahwa sedang dibahas
            if ($catatan && $rekap->usulan) {
                $warga = \App\Models\User::find($rekap->usulan->id_warga);
                if ($warga) {
                    app(\App\Services\NotifikasiService::class)->kirim(
                        \App\Enums\JenisNotifikasi::USULAN_SEDANG_DIBAHAS,
                        $warga, $rekap->usulan, 
                        ['kode_ayo' => $rekap->usulan->kode_ayo],
                        url: route('cek-status.detail', $rekap->usulan->kode_ayo)
                    );
                }
            }

            return redirect()->route('operator.bappeda.rekap-kota', ['status' => 'dibahas'])
                ->with('sukses', 'Catatan TAPD disimpan. Status usulan kini Sedang Dibahas.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }
    }

    public function tandaiLayakRekap(Request $request, int $id)
    {
        $request->validate([
            // ✅ Hapus max:500 agar tidak ada batasan
            'alasan_kelayakan' => ['required', 'string', 'min:5'], 
        ]);

        $rekap = RekapKota::findOrFail($id);

        if ($rekap->layak_musrenbang_kota) {
            return back()->with('error', 'Usulan ini sudah ditandai layak.');
        }

        try {
            $this->rekapSvc->tandaiLayakMusrenbang(
                $rekap, 
                $request->user(), 
                $request->alasan_kelayakan
            );

            return redirect()->route('rekap-kota', ['status' => 'semua']) // Sesuaikan nama route jika perlu
                ->with('sukses', 'Usulan berhasil ditandai LAYAK Musrenbang Kota.');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal tandai layak: ' . $e->getMessage());
            return back()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }
    }

    public function batalkanLayakRekap(Request $request, int $id)
    {
        $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $rekap = RekapKota::findOrFail($id);

        if (!$rekap->layak_musrenbang_kota) {
            return redirect()->route('operator.bappeda.rekap-kota')
                ->with('error', 'Usulan ini statusnya sudah Belum Layak.');
        }

        try {
            $this->rekapSvc->batalkanLayak(
                $rekap, 
                $request->user(), 
                $request->alasan_pembatalan
            );

            return redirect()->route('operator.bappeda.rekap-kota', ['status' => 'semua'])
                ->with('sukses', 'Kelayakan usulan ' . $rekap->kode_ayo_snapshot . ' berhasil dibatalkan.');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal batalkan layak: ' . $e->getMessage());
            return back()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }
    }

    public function kembalikanKeWilayah(Request $request, int $id)
    {
        $request->validate([
            'target' => 'required|in:KELURAHAN,KECAMATAN',
            'alasan' => 'required|string|min:5|max:500',
        ]);

        $rekap = RekapKota::findOrFail($id);

        try {
            $this->rekapSvc->kembalikanKeWilayah(
                $rekap, 
                $request->user(), 
                $request->target, 
                $request->alasan
            );

            return redirect()->route('operator.bappeda.rekap-kota')
                ->with('sukses', 'Usulan berhasil dikembalikan ke ' . strtolower($request->target) . '.');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal kembalikan dari rekap: ' . $e->getMessage());
            return back()->with('error', 'Gagal mengembalikan: ' . $e->getMessage());
        }
    }

    public function settingSiklus()
    {
        // PROTEKSI: Hanya Koordinator / Admin
        if (auth()->user()->role !== \App\Enums\Role::ADMIN && !auth()->user()->isKoordinatorBappeda()) {
            abort(403, 'Hanya Koordinator Bappeda yang dapat mengakses pengaturan ini.');
        }
        
        // Cari konfigurasi untuk tahun siklus terbaru di sistem, atau buat default jika belum ada
        $tahunAktif = tahun_siklus_aktif();
        
        $konfigurasi = \App\Models\KonfigurasiSiklus::firstOrCreate(
            ['tahun_siklus' => $tahunAktif],
            [
                'window_mulai' => now()->startOfYear(),
                'window_akhir' => now()->endOfYear(),
                'cut_off_rekap' => now()->addMonths(2),
                'tanggal_musrenbang_kota' => now()->addMonths(3),
                'sla_verifikasi_kelurahan' => 7,
                'sla_terus_kecamatan' => 3,
                'sla_terus_skpd' => 3,
                'sla_tanggapan_skpd' => 14,
                'sla_verifikasi_bappeda' => 7,
                'sla_keputusan_bappeda' => 7,
                'durasi_perpanjangan' => 3,
                'maks_perpanjangan' => 1,
                'durasi_perbaikan_bukti' => 5,
                'maks_perbaikan_bukti' => 3,
                'status' => 'AKTIF',
                'berlaku_mulai' => now(),
                'dibuat_oleh' => auth()->id(),
            ]
        );

        return view('operator.bappeda.setting.index', compact('konfigurasi', 'tahunAktif'));
    }

    public function updateSettingSiklus(Request $request)
    {
        // PROTEKSI: Hanya Koordinator / Admin
        if (auth()->user()->role !== \App\Enums\Role::ADMIN && !auth()->user()->isKoordinatorBappeda()) {
            abort(403, 'Hanya Koordinator Bappeda yang dapat mengakses pengaturan ini.');
        }
        
        $validated = $request->validate([
            'window_mulai' => 'required|date',
            'window_akhir' => 'required|date|after_or_equal:window_mulai',
            'cut_off_rekap' => 'required|date',
            'tanggal_musrenbang_kota' => 'required|date',
            'sla_verifikasi_kelurahan' => 'required|integer|min:1',
            'sla_terus_kecamatan' => 'required|integer|min:1',
            'sla_terus_skpd' => 'required|integer|min:1',
            'sla_tanggapan_skpd' => 'required|integer|min:1',
            'sla_verifikasi_bappeda' => 'required|integer|min:1',
            'sla_keputusan_bappeda' => 'required|integer|min:1',
            'durasi_perpanjangan' => 'required|integer|min:1',
            'maks_perpanjangan' => 'required|integer|min:0',
            'durasi_perbaikan_bukti' => 'required|integer|min:1',
            'maks_perbaikan_bukti' => 'required|integer|min:0',
        ]);

        try {
            $tahunAktif = tahun_siklus_aktif();
            $konfigurasi = \App\Models\KonfigurasiSiklus::where('tahun_siklus', $tahunAktif)->firstOrFail();
            
            $validated['dibuat_oleh'] = auth()->id();
            $konfigurasi->update($validated);

            return redirect()->route('operator.bappeda.setting')
                ->with('sukses', 'Pengaturan Siklus berhasil diperbarui.');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal update setting: ' . $e->getMessage());
            return back()->with('error', 'Gagal menyimpan pengaturan: ' . $e->getMessage());
        }
    }

    public function statistik()
    {
        $usulans = Usulan::where('tenant_id', auth()->user()->tenant_id)->get();

        $stats = [
            'total' => $usulans->count(),
            'anggaran' => $usulans->sum(fn($u) => ($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0)),
        ];

        $statusData = $usulans->groupBy('status.value')->map->count();
        
        return view('operator.bappeda.statistik', compact('stats', 'statusData'));
    }

    public function simpanHasilMusrenbang(Request $request, int $id)
    {
        $request->validate([
            'hasil_musrenbang' => ['required', 'string'],
            'catatan_musrenbang' => ['required', 'string', 'min:5'],
        ]);

        $rekap = RekapKota::findOrFail($id);

        try {
            $hasilEnum = \App\Enums\HasilMusrenbangKota::from($request->hasil_musrenbang);
            
            $this->rekapSvc->simpanHasilMusrenbang(
                $rekap,
                $hasilEnum,
                $request->catatan_musrenbang,
                $request->user()
            );

            return redirect()->route('operator.bappeda.rekap-kota')
                ->with('sukses', 'Keputusan Musrenbang Kota berhasil disimpan. Usulan telah dipindahkan ke Arsip.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menyimpan hasil: ' . $e->getMessage());
        }
    }

    public function arsipRekapKota(Request $request)
    {
        $tahunAktif = tahun_siklus_aktif();
        $allowedWilayah = $this->getFilteredWilayahIds();
        
        $filter = [
            'tahun' => $tahunAktif,
            'status' => \App\Enums\StatusRekapKota::SELESAI->value
        ];

        $rekapCollection = $this->rekapSvc->getDaftarRekapKota($filter);

        if ($allowedWilayah !== null) {
            $rekapCollection = $rekapCollection->filter(function($item) use ($allowedWilayah) {
                return $item->usulan && in_array($item->usulan->id_wilayah, $allowedWilayah);
            })->values();
        }

        // Pagination manual (sama seperti rekapKota)
        $page = $request->input('page', 1);
        $perPage = 15;
        $rekap = new \Illuminate\Pagination\LengthAwarePaginator(
            $rekapCollection->forPage($page, $perPage),
            $rekapCollection->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('operator.bappeda.rekap-kota.arsip', compact('rekap', 'tahunAktif'));
    }

    /*
    public function simpanTidakLayak(Request $request, int $id)
    {
        $request->validate([
            'alasan_tidak_layak' => ['required', 'string', 'min:5'],
        ]);

        $rekap = RekapKota::findOrFail($id);

        try {
            $this->rekapSvc->tandaiTidakLayak(
                $rekap,
                $request->alasan_tidak_layak,
                $request->user()
            );

            return redirect()->route('operator.bappeda.rekap-kota')
                ->with('sukses', 'Usulan telah ditandai TIDAK LAYAK dan dipindahkan ke Arsip.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }
    }
    */

    public function simpanTidakLayak(Request $request, int $id)
    {
        $request->validate(['alasan_tidak_layak' => ['required', 'string', 'min:5']]);
        $rekap = RekapKota::findOrFail($id);

        try {
            $this->rekapSvc->tandaiTidakLayak($rekap, $request->alasan_tidak_layak, $request->user());
            return redirect()->route('operator.bappeda.rekap-kota', ['status' => 'ditolak'])
                ->with('sukses', 'Usulan telah ditandai TIDAK LAYAK.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }
    }

    public function arsipkanDitolak(Request $request, int $id)
    {
        $rekap = RekapKota::findOrFail($id);
        try {
            $this->rekapSvc->arsipkanDitolak($rekap, $request->user());
            return redirect()->route('operator.bappeda.rekap-kota', ['status' => 'ditolak'])
                ->with('sukses', 'Usulan yang ditolak berhasil dipindahkan ke Arsip.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mengarsipkan: ' . $e->getMessage());
        }
    }

    public function batalkanPenolakan(Request $request, int $id)
    {
        $rekap = RekapKota::findOrFail($id);
        try {
            $this->rekapSvc->batalkanPenolakan($rekap, $request->user());
            return redirect()->route('operator.bappeda.rekap-kota', ['status' => 'belum'])
                ->with('sukses', 'Penolakan dibatalkan. Usulan kembali ke daftar Belum Layak.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membatalkan: ' . $e->getMessage());
        }
    }

    public function detailRekapKota(int $id)
    {
        $rekap = RekapKota::with([
            'usulan.warga',
            'usulan.wilayah.induk',
            'usulan.itemKamus.kategori',
            'usulan.rekomendasiAi.itemKamus',
            'usulan.riwayatStatus',
            'usulan.penerusanSkpd.buktiDukung',
            'skpdAsal',
        ])->findOrFail($id);

        // ✅ Ambil koordinat dalam bentuk teks WKT (POINT(lng lat))
        $lokasiWkt = \Illuminate\Support\Facades\DB::table('usulan')
            ->where('id', $rekap->usulan->id)
            ->select(\Illuminate\Support\Facades\DB::raw('ST_AsText(lokasi_pelapor) as wkt'))
            ->value('wkt');

        return view('operator.bappeda.rekap-kota.detail', compact('rekap', 'lokasiWkt'));
    }

    public function detailRekapKotaIframe(int $id)
    {
        $rekap = RekapKota::findOrFail($id);
        $lokasiWkt = \Illuminate\Support\Facades\DB::table('usulan')
            ->where('id', $rekap->usulan->id)
            ->select(\Illuminate\Support\Facades\DB::raw('ST_AsText(lokasi_pelapor) as wkt'))
            ->value('wkt');

        // ✅ TAMBAHKAN INI: URL GeoJSON untuk Batas Wilayah
        $kodeTenant = strtolower(app()->bound('tenant') ? app('tenant')->kode_tenant : 'yog');
        $urlGeoKelurahan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kelurahan.geojson']);
        $urlGeoKecamatan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kecamatan.geojson']);

        return view('operator.bappeda.rekap-kota.detail-iframe', compact('lokasiWkt', 'urlGeoKelurahan', 'urlGeoKecamatan'));
    }
}