<?php

namespace App\Http\Controllers;

use App\Enums\StatusKonsep;
use App\Enums\StatusPermintaanKonsep;
use App\Enums\JenisPermintaanKonsep;
use App\Models\KonsepKelurahan;
use App\Models\KonsepPermintaanPerbaikan;
use App\Models\Notifikasi;
use App\Models\User;
use App\Models\Wilayah;
use App\Models\BuktiDukung;
use App\Services\BuktiDukungService;
use App\Enums\StatusVerifikasiBukti;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BappedaController extends Controller
{
    public function __construct(
        private BuktiDukungService $buktiSvc,
    ) {}
    
    /**
     * List konsep DIVERIFIKASI_KECAMATAN yang menunggu verifikasi.
     */
    public function konsep(Request $request)
    {
        $tab = $request->query('tab', 'perlu_verifikasi');

        $query = KonsepKelurahan::with(['wilayah.induk', 'kampung', 'verifikatorKecamatan'])
            ->where('tahun_siklus', 2027);

        if ($tab === 'perlu_verifikasi') {
            $query->where('status', StatusKonsep::DIVERIFIKASI_KECAMATAN->value);
        } elseif ($tab === 'final') {
            $query->where('status', StatusKonsep::DIVERIFIKASI_BAPPEDA->value);
        }
        // tab 'semua' → no filter

        $konsep = $query
            ->orderByRaw("CASE WHEN status = 'DIVERIFIKASI_KECAMATAN' THEN 0 ELSE 1 END")
            ->orderBy('diverifikasi_kecamatan_pada', 'asc')
            ->paginate(20);

        $stats = [
            'perlu_verifikasi' => KonsepKelurahan::where('tahun_siklus', 2027)
                ->where('status', StatusKonsep::DIVERIFIKASI_KECAMATAN->value)->count(),
            'final' => KonsepKelurahan::where('tahun_siklus', 2027)
                ->where('status', StatusKonsep::DIVERIFIKASI_BAPPEDA->value)->count(),
            'perbaikan_aktif' => KonsepPermintaanPerbaikan::whereHas('konsepKelurahan', function ($q) {
                $q->where('tahun_siklus', 2027);
            })->where('asal_permintaan', 'BAPPEDA')
                ->whereIn('status', ['MENUNGGU', 'SEDANG_DIPERBAIKI', 'DIPERBAIKI'])
                ->count(),
        ];

        return view('operator.bappeda.konsep.index', compact('konsep', 'stats', 'tab'));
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

        $permintaanAktif = $konsep->permintaanPerbaikan
            ->whereIn('status', [
                StatusPermintaanKonsep::MENUNGGU,
                StatusPermintaanKonsep::SEDANG_DIPERBAIKI,
                StatusPermintaanKonsep::DIPERBAIKI,
            ])
            ->sortByDesc('diminta_pada')
            ->first();

        $bolehVerifikasiFinal = $konsep->status === StatusKonsep::DIVERIFIKASI_KECAMATAN
            && ! $permintaanAktif;

        $bolehMintaPerbaikan = $konsep->status === StatusKonsep::DIVERIFIKASI_KECAMATAN
            && ! $permintaanAktif;

        return view('operator.bappeda.konsep.show', compact(
            'konsep',
            'permintaanAktif',
            'bolehVerifikasiFinal',
            'bolehMintaPerbaikan'
        ));
    }

    /**
     * Verifikasi final: DIVERIFIKASI_KECAMATAN → DIVERIFIKASI_BAPPEDA.
     */
    public function verifikasiFinal(Request $request, int $id)
    {
        $user = $request->user();
        $konsep = KonsepKelurahan::findOrFail($id);

        if ($konsep->status !== StatusKonsep::DIVERIFIKASI_KECAMATAN) {
            return back()->withErrors([
                'verifikasi_final' => 'Hanya konsep berstatus Diverifikasi ' . label_wilayah() . ' yang bisa diverifikasi final. Saat ini: ' . $konsep->status->label() . '.',
            ]);
        }

        $adaPermintaanAktif = $konsep->permintaanPerbaikan()
            ->whereIn('status', ['MENUNGGU', 'SEDANG_DIPERBAIKI', 'DIPERBAIKI'])
            ->exists();

        if ($adaPermintaanAktif) {
            return back()->withErrors([
                'verifikasi_final' => 'Masih ada permintaan perbaikan yang berjalan. Selesaikan dulu.',
            ]);
        }

        $validated = $request->validate([
            'catatan_verifikasi' => 'nullable|string|max:1000',
        ]);

        $statusLama = $konsep->status;

        DB::transaction(function () use ($konsep, $validated, $user, $statusLama) {
            $konsep->forceFill([
                'status' => StatusKonsep::DIVERIFIKASI_BAPPEDA->value,
                'diverifikasi_bappeda_oleh' => $user->id,
                'diverifikasi_bappeda_pada' => now(),
                'catatan_verifikasi' => $validated['catatan_verifikasi'] ?? null,
            ])->save();

            app(\App\Services\AuditService::class)->log(
                \App\Enums\JenisAksi::VERIFIKASI,
                \App\Enums\EntitasAudit::USULAN,
                $konsep->id,
                ['status' => $statusLama->value],
                [
                    'status' => StatusKonsep::DIVERIFIKASI_BAPPEDA->value,
                    'diverifikasi_bappeda_oleh' => $user->id,
                ],
                'Konsep ' . label_kelurahan_lower() . ' diverifikasi final oleh Bappeda',
            );

            // Notifikasi ke kecamatan + kelurahan
            $this->kirimNotifikasiKonsep(
                $konsep,
                'KONSEP_VERIFIKASI_FINAL',
                "Konsep " . label_kelurahan() . " {$konsep->wilayah?->nama} telah diverifikasi final oleh Bappeda. Proses selesai.",
                "Konsep " . label_kelurahan_lower() . " {$konsep->wilayah?->nama} telah diverifikasi final oleh Bappeda.",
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

        if ($konsep->status !== StatusKonsep::DIVERIFIKASI_KECAMATAN) {
            return back()->withErrors([
                'minta_perbaikan' => 'Hanya konsep berstatus Diverifikasi ' . label_wilayah() . ' yang bisa dimintakan perbaikan oleh Bappeda.',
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

        $query = BuktiDukung::with([
            'penerusan.usulan.wilayah.induk',
            'penerusan.usulan.itemKamus.kategori',
            'penerusan.skpd',
            'uploader',
        ]);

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

        $stats = [
            'menunggu' => BuktiDukung::where('status_verifikasi', StatusVerifikasiBukti::MENUNGGU->value)->count(),
            'valid' => BuktiDukung::where('status_verifikasi', StatusVerifikasiBukti::VALID->value)->count(),
            'perbaikan' => BuktiDukung::where('status_verifikasi', StatusVerifikasiBukti::PERLU_PERBAIKAN->value)->count(),
            'tidak_valid' => BuktiDukung::where('status_verifikasi', StatusVerifikasiBukti::TIDAK_VALID->value)->count(),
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
}