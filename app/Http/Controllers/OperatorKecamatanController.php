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

        $tab = $request->query('tab', 'semua');

        $baseQuery = Usulan::whereIn('id_wilayah', $idKelurahan);

        // ✅ TAMBAHKAN STATISTIK DARI_SKPD
        $stats = [
            'semua' => (clone $baseQuery)->whereIn('status', [
                StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
                StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value,
                StatusUsulan::DIVERIFIKASI->value,
            ])->count(),

            'baru' => (clone $baseQuery)->whereIn('status', [
                StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
                StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value
            ])->count(),

            'dari_skpd' => (clone $baseQuery)->where('status', StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value)->count(), // <-- BARU

            'perlu_pencocokan' => (clone $baseQuery)->whereIn('status', [
                StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
                StatusUsulan::DIVERIFIKASI->value,
            ])->whereNull('id_item_kamus')->count(),

            'rekap_kecamatan' => (clone $baseQuery)->where('status', StatusUsulan::KEWENANGAN_KECAMATAN->value)->count(),

            'masuk' => (clone $baseQuery)->whereIn('status', [
                StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
                StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value
            ])->count(),
            'hampir_sla' => (clone $baseQuery)->whereNotNull('sla_deadline')->whereBetween('sla_deadline', [now(), now()->addDays(1)])->whereNotIn('status', ['SELESAI', 'DIARSIPKAN', 'LEWAT_SLA'])->count(),
            'lewat_sla' => (clone $baseQuery)->where('status', StatusUsulan::LEWAT_SLA->value)->count(),
            'diteruskan_skpd' => (clone $baseQuery)->where('status', StatusUsulan::DITERUSKAN_KE_SKPD->value)->count(),
        ];

        // Query Data berdasarkan Tab
        $query = Usulan::with(['warga', 'itemKamus', 'wilayah'])
            ->whereIn('id_wilayah', $idKelurahan);

        if ($tab === 'baru') {
            $query->whereIn('status', [
                StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
                StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value
            ]);
        } elseif ($tab === 'dari_skpd') {
            // ✅ TAMBAHKAN FILTER DARI SKPD
            $query->where('status', StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value);
        } elseif ($tab === 'perlu_pencocokan') {
            $query->whereIn('status', [
                StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
                StatusUsulan::DIVERIFIKASI->value,
            ])->whereNull('id_item_kamus');
        } elseif ($tab === 'rekap_kecamatan') {
            $query->where('status', StatusUsulan::KEWENANGAN_KECAMATAN->value);
        } else {
            $query->whereIn('status', [
                StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
                StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value,
                StatusUsulan::DIVERIFIKASI->value,
            ]);
        }

        $usulan = $query->orderBy('sla_deadline')->paginate(20)->withQueryString();

        return view('operator.kecamatan.antrean', compact('usulan', 'stats', 'tab'));
    }

    public function semua(Request $request)
    {
        $user = $request->user();
        $idKelurahan = $this->idKelurahanDiKecamatan($user);

        $search = $request->query('q');
        $status = $request->query('status');

        $query = Usulan::with(['warga', 'itemKamus', 'wilayah'])
            ->whereIn('id_wilayah', $idKelurahan)
            ->orderByDesc('created_at');

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('kode_ayo', 'ilike', "%{$search}%")
                  ->orWhere('permasalahan', 'ilike', "%{$search}%");
            });
        }

        if ($status) {
            $query->where('status', $status);
        }

        $usulan = $query->paginate(20)->withQueryString();

        $stats = [
            'total' => Usulan::whereIn('id_wilayah', $idKelurahan)->count(),
            'anggaran' => Usulan::whereIn('id_wilayah', $idKelurahan)
                ->sum(\Illuminate\Support\Facades\DB::raw('COALESCE(pembiayaan_kelurahan, 0) + COALESCE(pembiayaan_pd, 0) + COALESCE(pembiayaan_lain, 0)')),
        ];

        return view('operator.kecamatan.semua', compact('usulan', 'stats', 'search', 'status'));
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
            StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value, 
        ]);

        $canTarik = $usulan->status === StatusUsulan::KEWENANGAN_KELURAHAN;

        // ✅ CEK APAKAH BISA UBAH KEPUTUSAN (Human Error)
        $bisaUbahKeputusan = false;
        if (in_array($usulan->status->value, [
            StatusUsulan::KEWENANGAN_KECAMATAN->value,
            StatusUsulan::DITERUSKAN_KE_SKPD->value,
        ])) {
            if ($usulan->status === StatusUsulan::DITERUSKAN_KE_SKPD) {
                $penerusan = $usulan->penerusanSkpd()->orderByDesc('urutan')->first();
                $bisaUbahKeputusan = $penerusan && $penerusan->status_tanggapan === 'MENUNGGU';
            } else {
                $bisaUbahKeputusan = true;
            }
        }

        return view('operator.kecamatan.detail', compact(
            'usulan', 'allItems', 'kriteriaByItem', 'allSkpd', 'canProcess', 'canTarik', 'bisaUbahKeputusan'
        ));
    }

    public function putuskan(Request $request, int $id)
    {
        $user = $request->user();
        $idKelurahan = $this->idKelurahanDiKecamatan($user);

        $usulan = Usulan::whereIn('id_wilayah', $idKelurahan)->findOrFail($id);

        if (!in_array($usulan->status->value, [
            \App\Enums\StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
            \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value, 
            \App\Enums\StatusUsulan::DIVERIFIKASI->value,
        ])) {
            return back()->withErrors(['error' => 'Usulan tidak dalam status yang bisa diputuskan.']);
        }

        $mode = $request->input('mode');

        // VALIDASI: Sesuaikan dengan mode
        $rules = [
            'id_item_kamus' => 'required|exists:item_kamus_usulan,id',
            'mode' => 'required|in:kriteria,manual',
            'catatan' => 'nullable|string|max:500',
        ];

        if ($mode === 'kriteria') {
            $rules['id_kriteria'] = 'required|exists:item_kriteria_kewenangan,id';
        } elseif ($mode === 'manual') {
            $rules['kewenangan_manual'] = 'required|in:KECAMATAN,SKPD,KOTA';
            $rules['alasan_override'] = 'required|string|min:5';

            if ($request->input('kewenangan_manual') === 'SKPD') {
                $rules['id_skpd_manual'] = 'required|exists:skpd,id';
            }
        }

        $validated = $request->validate($rules);

        try {
            // 1. Jika operator mengubah/mencocokkan item kamus terlebih dahulu
            if (!empty($validated['id_item_kamus']) && $usulan->id_item_kamus !== $validated['id_item_kamus']) {
                $usulan->forceFill(['id_item_kamus' => $validated['id_item_kamus']])->save();
            }

            // 2. Proses keputusan kewenangan berdasarkan mode
            if ($mode === 'kriteria') {
                $kriteria = \App\Models\ItemKriteriaKewenangan::findOrFail($validated['id_kriteria']);

                if ($usulan->id_item_kamus !== $kriteria->id_item) {
                    $usulan->forceFill(['id_item_kamus' => $kriteria->id_item])->save();
                    $usulan->refresh(); 
                }
                
                $this->kewenangan->putuskanBerdasarkanKriteria(
                    $usulan,
                    $kriteria,
                    $user,
                    $validated['catatan'] ?? null,
                    'KECAMATAN' 
                );
            } elseif ($mode === 'manual') { // ✅ PERBAIKAN: Gunakan $mode, bukan empty()
                $skpd = !empty($validated['id_skpd_manual']) ? \App\Models\Skpd::find($validated['id_skpd_manual']) : null;
                
                $this->kewenangan->putuskanManual(
                    $usulan,
                    \App\Enums\Kewenangan::from($validated['kewenangan_manual']),
                    $user,
                    $skpd,
                    $validated['alasan_override'] ?? 'Diputuskan manual oleh ' . label_wilayah(),
                    'KECAMATAN'
                );
            } else {
                return back()->withErrors(['error' => 'Mode keputusan tidak valid.']);
            }

            return redirect()->route('operator.kecamatan.detail', $id)
                ->with('sukses', 'Keputusan kewenangan berhasil disimpan.');

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal putuskan usulan: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Gagal memproses: ' . $e->getMessage()])->withInput();
        }
    }

    public function ubahKeputusan(Request $request, int $id)
    {
        $user = $request->user();
        $idKelurahan = $this->idKelurahanDiKecamatan($user);
        $usulan = Usulan::whereIn('id_wilayah', $idKelurahan)->findOrFail($id);

        $allowed = [
            StatusUsulan::KEWENANGAN_KECAMATAN->value,
            StatusUsulan::DITERUSKAN_KE_SKPD->value,
        ];

        if (!in_array($usulan->status->value, $allowed)) {
            return back()->withErrors(['error' => 'Usulan tidak dalam status yang bisa diubah.']);
        }

        // Cek jika sudah DITERUSKAN_KE_SKPD, pastikan SKPD belum menanggapi
        if ($usulan->status === StatusUsulan::DITERUSKAN_KE_SKPD) {
            $penerusan = $usulan->penerusanSkpd()->orderByDesc('urutan')->first();
            if ($penerusan && $penerusan->status_tanggapan !== 'MENUNGGU') {
                return back()->withErrors(['error' => 'SKPD sudah menanggapi usulan ini. Tidak bisa diubah.']);
            }
        }

        try {
            DB::transaction(function () use ($usulan, $user) {
                $statusLama = $usulan->status->value;

                // Kembalikan status ke DITERUSKAN_KE_KECAMATAN agar bisa diputuskan ulang
                $usulan->forceFill([
                    'status' => StatusUsulan::DITERUSKAN_KE_KECAMATAN,
                    'sla_deadline' => null,
                ])->save();

                RiwayatStatus::create([
                    'id_usulan' => $usulan->id,
                    'status_lama' => $statusLama,
                    'status_baru' => StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
                    'aktor' => $user->id,
                    'waktu' => now(),
                    'catatan' => "Keputusan diubah oleh " . label_wilayah_lower() . " (koreksi human error).",
                ]);

                app(\App\Services\AuditService::class)->log(
                    \App\Enums\JenisAksi::UPDATE,
                    \App\Enums\EntitasAudit::USULAN,
                    $usulan->id,
                    ['status' => $statusLama],
                    ['status' => StatusUsulan::DITERUSKAN_KE_KECAMATAN->value],
                    "Ubah keputusan oleh Kecamatan (Human Error)",
                );
            });

            return redirect()->route('operator.kecamatan.detail', $id)
                ->with('sukses', 'Keputusan berhasil diubah. Silakan putuskan ulang.');
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => 'Gagal mengubah keputusan: ' . $e->getMessage()]);
        }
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
            ->where('tahun_siklus', tahun_siklus_aktif())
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
            ->with('sukses', 'Permintaan perbaikan terkirim ke ' . label_kelurahan_lower() . '.');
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

        if ($konsep->status !== \App\Enums\StatusKonsep::DISEPAKATI_FORUM) {
            return back()->withErrors([
                'verifikasi_konsep' => 'Hanya konsep berstatus Disepakati Forum yang bisa diverifikasi. Saat ini: ' . $konsep->status->label() . '.',
            ]);
        }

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

    public function statistik()
    {
        $idKelurahan = $this->idKelurahanDiKecamatan(auth()->user());
        $usulans = Usulan::whereIn('id_wilayah', $idKelurahan)->get();

        $stats = [
            'total' => $usulans->count(),
            'anggaran' => $usulans->sum(fn($u) => ($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0)),
        ];

        $statusData = $usulans->groupBy('status.value')->map->count();
        
        return view('operator.kecamatan.statistik', compact('stats', 'statusData'));
    }

    public function kembalikanKeKelurahan(Request $request, int $id)
    {
        $user = $request->user();
        $usulan = Usulan::whereIn('id_wilayah', $this->idKelurahanDiKecamatan($user))->findOrFail($id);

        $request->validate([
            'catatan_pengembalian' => 'required|string|min:10|max:1000',
        ]);

        $usulan->update([
            'status' => \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_KELURAHAN,
        ]);

        \App\Models\RiwayatStatus::create([
            'id_usulan' => $usulan->id,
            'status_lama' => $usulan->getOriginal('status')->value ?? $usulan->status->value,
            'status_baru' => \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_KELURAHAN->value,
            'aktor' => $user->id,
            'waktu' => now(),
            'catatan' => "Dikembalikan oleh Kecamatan: " . $request->catatan_pengembalian,
        ]);

        try {
            $operatorKelurahan = \App\Models\User::where('role', 'OP_KELURAHAN')
                ->where('id_wilayah', $usulan->id_wilayah)
                ->where('aktif', true)
                ->get();

            foreach ($operatorKelurahan as $op) {
                \App\Models\Notifikasi::create([
                    'id_user' => $op->id,
                    'id_usulan' => $usulan->id,
                    'jenis' => 'USULAN_DIKEMBALIKAN_KE_KELURAHAN',
                    'pesan' => "Usulan dikembalikan ke Kelurahan\n\nUsulan {$usulan->kode_ayo} dikembalikan oleh Kecamatan. Catatan: {$request->catatan_pengembalian}",
                    'url' => route('operator.kelurahan.detail', $usulan->id),
                    'kanal' => 'IN_APP',
                    'terkirim_pada' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            \Log::warning('Gagal kirim notifikasi pengembalian: ' . $e->getMessage());
        }

        return back()->with('sukses', 'Usulan telah dikembalikan ke Kelurahan untuk diperbaiki.');
    }

    public function cetakForm3()
    {
        $user = auth()->user();
        $idKecamatan = $user->id_wilayah;
        $tahun = tahun_siklus_aktif();

        $kelurahans = \App\Models\Wilayah::where('level', 'KELURAHAN')
            ->where('id_induk', $idKecamatan)
            ->where('aktif', true)
            ->orderBy('nama')
            ->get();

        $dataKelurahan = [];

        foreach ($kelurahans as $kel) {
            $konsep = \App\Models\KonsepKelurahan::where('id_wilayah', $kel->id)
                ->where('tahun_siklus', $tahun)
                ->first();

            $statusValid = [
                \App\Enums\StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
                \App\Enums\StatusUsulan::DITERUSKAN_KE_SKPD->value,
                \App\Enums\StatusUsulan::KEWENANGAN_KECAMATAN->value,
            ];

            $usulans = \App\Models\Usulan::with(['itemKamus', 'penerusanSkpd.skpd'])
                ->where('id_wilayah', $kel->id)
                ->whereIn('status', $statusValid)
                ->orderBy('id_item_kamus')
                ->get();

            $dataKelurahan[] = [
                'kelurahan' => $kel,
                'konsep' => $konsep,
                'usulans' => $usulans,
            ];
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('operator.kecamatan.pdf.form3', compact('user', 'dataKelurahan', 'tahun'))
            ->setPaper('a4', 'landscape');

        return $pdf->stream('Form-3-Musrenbang-' . str_replace(' ', '-', $user->wilayah?->nama) . '.pdf');
    }

    public function petaUsulanIframe($id)
    {
        $user = auth()->user();
        $idKelurahan = $this->idKelurahanDiKecamatan($user);
        $usulan = Usulan::whereIn('id_wilayah', $idKelurahan)->findOrFail($id);

        $lokasiWkt = \Illuminate\Support\Facades\DB::table('usulan')
            ->where('id', $usulan->id)
            ->select(\Illuminate\Support\Facades\DB::raw('COALESCE(ST_AsText(lokasi_pekerjaan), ST_AsText(lokasi_pelapor)) as wkt'))
            ->value('wkt');

        return view('operator.kecamatan.map-iframe', compact('lokasiWkt'));
    }
}