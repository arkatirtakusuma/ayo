<?php

namespace App\Http\Controllers;

use App\Enums\AlasanPenolakan;
use App\Enums\Kewenangan;
use App\Enums\LevelPenolakan;
use App\Enums\StatusKonsep;
use App\Enums\StatusUsulan;
use App\Models\ItemKamusUsulan;
use App\Models\ItemKriteriaKewenangan;
use App\Models\Penolakan;
use App\Models\RiwayatStatus;
use App\Models\Skpd;
use App\Models\Usulan;
use App\Services\KewenanganService;
use App\Enums\JenisPermintaanKonsep;
use App\Enums\StatusPermintaanKonsep;
use App\Models\KonsepKelurahan;
use App\Models\KonsepKampung;
use App\Models\KonsepPermintaanPerbaikan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperatorKelurahanController extends Controller
{
    public function __construct(
        private KewenanganService $kewenangan,
    ) {}

    /**
     * Mendapatkan tahun siklus aktif secara dinamis via helper
     */
    private function getTahunSiklus(): int
    {
        return tahun_siklus_aktif();
    }

    /**
     * Guard v16.7: Pastikan konsep tidak terkunci sebelum diubah.
     *
     * Konsep terkunci jika:
     *  - Status BUKAN DRAFT (sudah diajukan ke Kemantren/Bappeda/final), DAN
     *  - TIDAK ADA permintaan perbaikan aktif (MENUNGGU / SEDANG_DIPERBAIKI).
     *
     * Jika ada permintaan perbaikan aktif → otomatis UNLOCK agar operator
     * bisa memperbaiki. Ini melengkapi UI disable di konsep.blade.php.
     */
    private function pastikanKonsepTidakTerkunci(KonsepKelurahan $konsep): void
    {
        if ($konsep->status === StatusKonsep::DRAFT) {
            return; // Draft bebas diedit
        }

        $adaPermintaanAktif = $konsep->permintaanPerbaikan()
            ->whereIn('status', [
                StatusPermintaanKonsep::MENUNGGU->value,
                StatusPermintaanKonsep::SEDANG_DIPERBAIKI->value,
            ])
            ->exists();

        if (! $adaPermintaanAktif) {
            abort(403, 'Konsep sedang terkunci menunggu verifikasi ' . label_wilayah() . '.');
        }
    }

    public function antrean(Request $request)
    {
        $user = $request->user();
        $tab = $request->query('tab', 'semua');

        $baseQuery = Usulan::where('id_wilayah', $user->id_wilayah);

        // ✅ PERBAIKAN: Hitung statistik secara statis untuk semua tab
        $stats = [
            'semua' => (clone $baseQuery)->whereIn('status', [
                StatusUsulan::USULAN_BARU->value,
                StatusUsulan::DIVERIFIKASI->value,
                StatusUsulan::DIKEMBALIKAN_KE_KELURAHAN->value,
            ])->count(),

            'baru' => (clone $baseQuery)->where('status', StatusUsulan::USULAN_BARU->value)->count(),

            'perlu_pencocokan' => (clone $baseQuery)->whereIn('status', [
                StatusUsulan::USULAN_BARU->value,
                StatusUsulan::DIVERIFIKASI->value,
            ])->whereNull('id_item_kamus')->count(),

            'dikembalikan' => (clone $baseQuery)->where('status', StatusUsulan::DIKEMBALIKAN_KE_KELURAHAN->value)->count(),

            'hampir_sla' => (clone $baseQuery)->whereNotNull('sla_deadline')->whereBetween('sla_deadline', [now(), now()->addDays(2)])->whereNotIn('status', ['SELESAI', 'DIARSIPKAN', 'LEWAT_SLA'])->count(),
            
            'lewat_sla' => (clone $baseQuery)->where('status', StatusUsulan::LEWAT_SLA->value)->count(),
            
            'selesai_bulan_ini' => (clone $baseQuery)->where('status', StatusUsulan::SELESAI->value)->whereMonth('updated_at', now()->month)->whereYear('updated_at', now()->year)->count(),
        ];

        $query = Usulan::with(['warga', 'itemKamus', 'wilayah'])
            ->where('id_wilayah', $user->id_wilayah);

        if ($tab === 'baru') {
            $query->where('status', StatusUsulan::USULAN_BARU->value);
        } elseif ($tab === 'perlu_pencocokan') {
            $query->whereIn('status', [StatusUsulan::USULAN_BARU->value, StatusUsulan::DIVERIFIKASI->value])->whereNull('id_item_kamus');
        } elseif ($tab === 'dikembalikan') {
            $query->where('status', StatusUsulan::DIKEMBALIKAN_KE_KELURAHAN->value);
        } else {
            $query->whereIn('status', [
                StatusUsulan::USULAN_BARU->value,
                StatusUsulan::DIVERIFIKASI->value,
                StatusUsulan::DIKEMBALIKAN_KE_KELURAHAN->value,
            ]);
        }

        $usulan = $query->orderBy('sla_deadline')->paginate(20)->withQueryString();

        return view('operator.kelurahan.antrean', compact('usulan', 'stats', 'tab'));
    }

    public function semua(Request $request)
    {
        $user = $request->user();
        $search = $request->query('q');
        $status = $request->query('status');

        $query = Usulan::with(['warga', 'itemKamus', 'wilayah'])
            ->where('id_wilayah', $user->id_wilayah)
            ->orderByDesc('created_at');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('kode_ayo', 'ilike', "%{$search}%")
                  ->orWhere('permasalahan', 'ilike', "%{$search}%");
            });
        }

        if ($status) {
            $query->where('status', $status);
        }

        $usulan = $query->paginate(20)->withQueryString();

        $stats = [
            'total' => Usulan::where('id_wilayah', $user->id_wilayah)->count(),
            'anggaran' => Usulan::where('id_wilayah', $user->id_wilayah)
                ->sum(\Illuminate\Support\Facades\DB::raw('COALESCE(pembiayaan_kelurahan, 0) + COALESCE(pembiayaan_pd, 0) + COALESCE(pembiayaan_lain, 0)')),
        ];

        // ✅ Ambil item kamus untuk form inisiatif (diurutkan berdasarkan kode)
        $allItems = \App\Models\ItemKamusUsulan::with('kategori')
            ->where('tahun_kamus', tahun_siklus_aktif())
            ->where('aktif', true)
            ->orderBy('kode') // <-- Urutkan berdasarkan kode kamus
            ->get();

        // ✅ Ambil daftar SKPD untuk keperluan Override Manual
        $allSkpd = \App\Models\Skpd::orderBy('nama')->get();

        $allSkpd = \App\Models\Skpd::orderBy('nama')->get();

        // ✅ TAMBAHKAN INI: URL GeoJSON Dinamis
        $kodeTenant = strtolower(app()->bound('tenant') ? app('tenant')->kode_tenant : 'yog');
        $urlGeoKelurahan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kelurahan.geojson']);
        $urlGeoKecamatan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kecamatan.geojson']);

        return view('operator.kelurahan.semua', compact('usulan', 'stats', 'search', 'status', 'allItems', 'allSkpd', 'urlGeoKelurahan', 'urlGeoKecamatan'));
    }

    /**
     * Helper: apakah siklus tahun ini boleh diisi?
     * - Tahun harus = tahun_siklus_aktif()
     * - Jika KonfigurasiSiklus ada: cek window_mulai & window_akhir
     * - Jika KonfigurasiSiklus tidak ada: fallback = boleh (backward compatible)
     */
    private function isPeriodeAktif(int $tahun): bool
    {
        if ($tahun !== $this->getTahunSiklus()) {
            return false;
        }

        $konfig = \App\Models\KonfigurasiSiklus::where('tahun_siklus', $tahun)->first();

        // Belum ada KonfigurasiSiklus → izinkan (backward compatible).
        // Ubah ke `return false;` jika ingin strict (Bappeda wajib buat dulu).
        if (! $konfig) {
            return true;
        }

        $now = now();
        if ($konfig->window_mulai && $now->lt($konfig->window_mulai)) return false;
        if ($konfig->window_akhir && $now->gt($konfig->window_akhir)) return false;

        return true;
    }

    /**
     * INDEX: daftar semua konsep per tahun untuk kelurahan ini.
     */
    public function konsep(Request $request)
    {
        $user = $request->user();
        $tahunAktif = $this->getTahunSiklus();

        $konsepList = KonsepKelurahan::with(['kampung', 'permintaanPerbaikan'])
            ->where('id_wilayah', $user->id_wilayah)
            ->orderByDesc('tahun_siklus')
            ->get();

        $adaKonsepTahunIni = $konsepList->firstWhere('tahun_siklus', $tahunAktif);
        $periodeAktif = $this->isPeriodeAktif($tahunAktif);
        $bolehBuatBaru = ! $adaKonsepTahunIni && $periodeAktif;

        return view('operator.kelurahan.konsep-index', compact(
            'konsepList', 'tahunAktif', 'adaKonsepTahunIni', 'periodeAktif', 'bolehBuatBaru'
        ));
    }

    /**
     * FORM: tampilkan / edit konsep untuk tahun tertentu.
     * Readonly jika bukan tahun aktif atau periode tidak aktif.
     */
    public function konsepForm(Request $request, int $tahun)
    {
        $user = $request->user();
        $tahunAktif = $this->getTahunSiklus();
        $isTahunAktif = $tahun === $tahunAktif;
        $periodeAktif = $this->isPeriodeAktif($tahun);

        $konsep = KonsepKelurahan::with(['kampung', 'permintaanPerbaikan.peminta'])
            ->where('id_wilayah', $user->id_wilayah)
            ->where('tahun_siklus', $tahun)
            ->first();

        $permintaanAktif = $konsep
            ? $konsep->permintaanPerbaikan->whereIn('status', [
                StatusPermintaanKonsep::MENUNGGU,
                StatusPermintaanKonsep::SEDANG_DIPERBAIKI,
            ])
            : collect();

        // ✅ TAMBAHKAN INI: Ambil request perbaikan terakhir (untuk banner dinamis)
        $latestRequest = $konsep
        ? $konsep->permintaanPerbaikan->sortByDesc('diminta_pada')->first()
        : null;

        // Konsep terkunci = sudah diajukan dan tidak ada permintaan perbaikan aktif
        $isLocked = $konsep
            && $konsep->status !== \App\Enums\StatusKonsep::DRAFT
            && $permintaanAktif->isEmpty();

        // Readonly final = bukan tahun aktif ATAU periode tidak aktif ATAU terkunci
        $isReadonly = ! $isTahunAktif || ! $periodeAktif || $isLocked;

        return view('operator.kelurahan.konsep', compact(
            'konsep', 'permintaanAktif', 'tahun', 'tahunAktif',
            'isTahunAktif', 'periodeAktif', 'isLocked', 'isReadonly', 'latestRequest' // <-- Tambahkan
        ));
    }

    public function simpanKonsep(Request $request)
    {
        $user = $request->user();
        $tahun = $this->getTahunSiklus();

        $validated = $request->validate([
            'tema_utama' => 'nullable|string',
            'lokasi_prioritas_utama' => 'nullable|string',
        ]);

        $existing = KonsepKelurahan::where('id_wilayah', $user->id_wilayah)
            ->where('tahun_siklus', $tahun)
            ->first();

        // Guard: cegah edit saat terkunci (menunggu verifikasi Kemantren)
        if ($existing) {
            $this->pastikanKonsepTidakTerkunci($existing);

            $existing->forceFill([
                'tema_utama' => $validated['tema_utama'],
                'lokasi_prioritas_utama' => $validated['lokasi_prioritas_utama'],
                'disepakati_lurah_pada' => $existing->disepakati_lurah_pada ?? now(),
            ])->save();
        } else {
            KonsepKelurahan::create([
                'tenant_id' => $user->tenant_id,
                'id_wilayah' => $user->id_wilayah,
                'tahun_siklus' => $tahun,
                'tema_utama' => $validated['tema_utama'],
                'lokasi_prioritas_utama' => $validated['lokasi_prioritas_utama'],
                'status' => 'DRAFT',
                'disepakati_lurah_pada' => now(),
            ]);
        }

        return redirect()
        ->route('operator.kelurahan.konsep.form', ['tahun' => $tahun])
        ->with('sukses', 'Tema utama ' . label_kelurahan_lower() . ' berhasil disimpan.');
    }

    public function ajukanKonsep(Request $request, int $id)
    {
        if (! $this->isPeriodeAktif($this->getTahunSiklus())) {
            abort(403, 'Periode perencanaan tahun ini belum dibuka atau sudah ditutup.');
        }
        
        $user = $request->user();
        $tahun = $this->getTahunSiklus();

        $konsep = KonsepKelurahan::where('id', $id)
            ->where('id_wilayah', $user->id_wilayah)
            ->where('tahun_siklus', $tahun)
            ->firstOrFail();

        if ($konsep->status !== \App\Enums\StatusKonsep::DRAFT) {
            return back()->withErrors(['error' => 'Konsep tidak dalam status Draft.']);
        }

        // Validasi minimal
        if (empty($konsep->tema_utama) || empty($konsep->lokasi_prioritas_utama)) {
            return back()->withErrors(['error' => 'Tema Utama dan Lokasi Prioritas wajib diisi sebelum diajukan ke ' . label_wilayah() . '.']);
        }

        $konsep->update([
            'status' => \App\Enums\StatusKonsep::DISEPAKATI_FORUM,
            'disepakati_forum_pada' => now(),
        ]);

        // Notifikasi ke Operator Kecamatan
        try {
            $operatorKecamatan = \App\Models\User::where('role', 'OP_KECAMATAN')
                ->where('id_wilayah', $konsep->wilayah->id_induk)
                ->where('aktif', true)
                ->get();

            foreach ($operatorKecamatan as $op) {
                \App\Models\Notifikasi::create([
                    'id_user' => $op->id,
                    'id_usulan' => null,
                    'jenis' => 'KONSEP_DIAJUKAN',
                    'pesan' => "Kelurahan {$konsep->wilayah->nama} telah menyepakati Konsep Pembangunan di forum. Mohon verifikasi.",
                    'url' => route('operator.kecamatan.konsep.detail', $konsep->id),
                    'kanal' => 'IN_APP',
                    'terkirim_pada' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            \Log::warning('Gagal kirim notifikasi pengajuan konsep: ' . $e->getMessage());
        }

        return back()->with('sukses', 'Konsep berhasil diajukan ke ' . label_wilayah() . '. Menunggu verifikasi.');
    }

    public function tanggapiPermintaan(Request $request, int $id)
    {
        $user = $request->user();

        $permintaan = KonsepPermintaanPerbaikan::whereHas('konsepKelurahan', function ($q) use ($user) {
            $q->where('id_wilayah', $user->id_wilayah);
        })->findOrFail($id);

        $validated = $request->validate([
            'aksi' => 'required|in:proses,selesai',
            'catatan_kelurahan' => 'nullable|string|max:1000',
        ]);

        if ($validated['aksi'] === 'proses') {
            $permintaan->forceFill([
                'status' => StatusPermintaanKonsep::SEDANG_DIPERBAIKI->value,
                'ditanggapi_oleh' => $user->id,
                'ditanggapi_pada' => now(),
                'catatan_kelurahan' => $validated['catatan_kelurahan'] ?? null,
            ])->save();

            return back()->with('sukses', 'Perbaikan dimulai. Update konsep, lalu kirim ke ' . label_wilayah_lower() . '.');
        }

        if ($permintaan->status !== StatusPermintaanKonsep::SEDANG_DIPERBAIKI) {
            return back()->withErrors([
                'tanggapi' => 'Mulai perbaikan dulu sebelum menandai selesai.',
            ]);
        }

        $permintaan->forceFill([
            'status' => StatusPermintaanKonsep::DIPERBAIKI->value,
            'catatan_kelurahan' => $validated['catatan_kelurahan'] ?? $permintaan->catatan_kelurahan,
            'selesai_pada' => now(),
        ])->save();

        // =================================================================
        // ✅ NOTIFIKASI KE BAPPEDA (Hanya jika permintaan berasal dari BAPPEDA)
        // Diletakkan di sini karena Kelurahan BARU SAJA selesai memperbaiki.
        // =================================================================
        if ($permintaan->asal_permintaan === 'BAPPEDA') {
            try {
                $bappedaUsers = \App\Models\User::where('role', \App\Enums\Role::BAPPEDA)->get();
                foreach ($bappedaUsers as $op) {
                    \App\Models\Notifikasi::create([
                        'id_user' => $op->id,
                        'id_usulan' => null,
                        'jenis' => 'KONSEP_PERBAIKAN_DIKIRIM',
                        'pesan' => "Kelurahan {$permintaan->konsepKelurahan?->wilayah?->nama} telah mengirim perbaikan konsep. Mohon di-review.",
                        'url' => route('operator.bappeda.konsep.detail', $permintaan->id_konsep_kelurahan),
                        'kanal' => 'IN_APP',
                        'terkirim_pada' => now(),
                    ]);
                }
            } catch (\Throwable $e) {
                \Log::warning('Gagal kirim notifikasi perbaikan ke Bappeda: ' . $e->getMessage());
            }
        }

        // Notifikasi ke Kecamatan (jika perbaikan dari Bappeda, kecamatan hanya sekedar tahu)
        try {
            $idKecamatan = $permintaan->konsepKelurahan?->wilayah?->id_induk;
            if ($idKecamatan) {
                $operatorKecamatan = \App\Models\User::where('role', 'OP_KECAMATAN')
                    ->where('id_wilayah', $idKecamatan)
                    ->where('aktif', true)
                    ->get();

                foreach ($operatorKecamatan as $op) {
                    \App\Models\Notifikasi::create([
                        'id_user' => $op->id,
                        'id_usulan' => null,
                        'jenis' => 'KONSEP_PERBAIKAN_DIKIRIM',
                        'pesan' => label_kelurahan() . " {$permintaan->konsepKelurahan?->wilayah?->nama} telah mengirim perbaikan konsep. Mohon verifikasi.",
                        'url' => route('operator.kecamatan.konsep.detail', $permintaan->id_konsep_kelurahan),
                        'kanal' => 'IN_APP',
                        'terkirim_pada' => now(),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('Gagal kirim notifikasi perbaikan ke Kecamatan', ['error' => $e->getMessage()]);
        }

        return back()->with('sukses', 'Perbaikan konsep telah dikirim ke ' . label_wilayah_lower() . ' untuk verifikasi.');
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

        // 1. Ambil item kamus berdasarkan tahun siklus usulan
        $allItems = ItemKamusUsulan::with('kategori')
            ->where('tahun_kamus', $usulan->tahun_siklus)
            ->where('aktif', true)
            ->orderBy('nama_item')
            ->get();

        // 2. FALLBACK: Jika kosong, ambil tahun terbaru
        if ($allItems->isEmpty()) {
            $tahunTerbaru = ItemKamusUsulan::max('tahun_kamus') ?? date('Y');
            $allItems = ItemKamusUsulan::with('kategori')
                ->where('tahun_kamus', $tahunTerbaru)
                ->where('aktif', true)
                ->orderBy('nama_item')
                ->get();
        }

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
            StatusUsulan::DIKEMBALIKAN_KE_KELURAHAN->value,
        ]);

        // ✅ CEK APAKAH BISA UBAH KEPUTUSAN (Human Error)
        $bisaUbahKeputusan = false;
        if (in_array($usulan->status->value, [
            StatusUsulan::KEWENANGAN_KELURAHAN->value,
            StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
            StatusUsulan::DITERUSKAN_KE_SKPD->value,
        ])) {
            if ($usulan->status === StatusUsulan::DITERUSKAN_KE_SKPD) {
                $penerusan = $usulan->penerusanSkpd()->orderByDesc('urutan')->first();
                $bisaUbahKeputusan = $penerusan && $penerusan->status_tanggapan === 'MENUNGGU';
            } else {
                $bisaUbahKeputusan = true;
            }
        }

        // Ambil daftar pertanyaan progres
        $pertanyaanProgres = $usulan->pertanyaanProgres()->orderByDesc('diajukan_pada')->get();

        // Hapus $lokasiWkt dari sini karena sudah ditangani oleh method petaUsulanIframe()
        
        return view('operator.kelurahan.detail', compact(
            'usulan', 'allItems', 'kriteriaByItem', 'allSkpd', 'canProcess',
            'pertanyaanProgres', 'bisaUbahKeputusan'
        ));
    }

    public function putuskan(Request $request, int $id)
    {
        $user = $request->user();
        $usulan = Usulan::where('id_wilayah', $user->id_wilayah)->findOrFail($id);

        if (! in_array($usulan->status->value, [
            StatusUsulan::USULAN_BARU->value,
            StatusUsulan::DIVERIFIKASI->value,
            StatusUsulan::DIKEMBALIKAN_KE_KELURAHAN->value,
        ])) {
            return back()->withErrors(['putuskan' => 'Usulan tidak dalam status yang bisa diputuskan.']);
        }

        $mode = $request->input('mode');

        // VALIDASI: Pembiayaan, Kelompok Sasaran, dan Kewenangan
        $rules = [
            'id_item_kamus' => 'required|exists:item_kamus_usulan,id',
            'mode' => 'required|in:kriteria,manual',
            'catatan' => 'nullable|string|max:500',
            'pembiayaan_kelurahan' => 'nullable|numeric|min:0',
            'pembiayaan_pd' => 'nullable|numeric|min:0',
            'pembiayaan_lain' => 'nullable|numeric|min:0',
            'uraian_kelompok_sasaran' => 'required|string|min:5', // <-- Ubah jadi required
            'sasaran_miskin' => 'nullable|boolean',
            'sasaran_difabel' => 'nullable|boolean',
            'sasaran_anak' => 'nullable|boolean',
            'sasaran_perempuan' => 'nullable|boolean',
            'sasaran_lansia' => 'nullable|boolean',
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

        // ✅ TAMBAHKAN: Validasi minimal satu pembiayaan > 0
        $totalPembiayaan = ($validated['pembiayaan_kelurahan'] ?? 0) + ($validated['pembiayaan_pd'] ?? 0) + ($validated['pembiayaan_lain'] ?? 0);
        if ($totalPembiayaan <= 0) {
            return back()->withErrors(['pembiayaan_kelurahan' => 'Minimal salah satu dari Pembiayaan Kelurahan/PD/Lain-lain harus diisi lebih dari 0.'])->withInput();
        }

        // Validasi: kriteria harus milik item yang dipilih
        if ($mode === 'kriteria') {
            $item = ItemKamusUsulan::findOrFail($validated['id_item_kamus']);
            $kriteria = ItemKriteriaKewenangan::findOrFail($validated['id_kriteria']);

            if ((int) $kriteria->id_item !== (int) $item->id) {
                return back()->withErrors([
                    'putuskan' => 'Kriteria yang dipilih tidak sesuai dengan item kamus. Silakan pilih ulang kriteria.',
                ])->withInput();
            }
        }

        try {
            DB::transaction(function () use ($usulan, $validated, $user, $mode, $request) {
                // 1. SIMPAN PEMBIAYAAN & KELOMPOK SASARAN
                $usulan->update([
                    'pembiayaan_kelurahan' => $validated['pembiayaan_kelurahan'] ?? 0,
                    'pembiayaan_pd' => $validated['pembiayaan_pd'] ?? 0,
                    'pembiayaan_lain' => $validated['pembiayaan_lain'] ?? 0,
                    'uraian_kelompok_sasaran' => $validated['uraian_kelompok_sasaran'] ?? null,
                    'sasaran_miskin' => $request->has('sasaran_miskin'),
                    'sasaran_difabel' => $request->has('sasaran_difabel'),
                    'sasaran_anak' => $request->has('sasaran_anak'),
                    'sasaran_perempuan' => $request->has('sasaran_perempuan'),
                    'sasaran_lansia' => $request->has('sasaran_lansia'),
                ]);

                $item = ItemKamusUsulan::findOrFail($validated['id_item_kamus']);

                if ((int) $usulan->id_item_kamus !== (int) $item->id) {
                    $usulan->forceFill([
                        'id_item_kamus' => $item->id,
                        'id_kategori_item' => $item->id_kategori_item,
                    ])->save();
                
                    // SNAPSHOT v17.0: refresh snapshot saat ganti item kamus
                    $usulan->applySnapshotFromKamus($item);
                }

                if ($mode === 'kriteria') {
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

    public function ubahKeputusan(Request $request, int $id)
    {
        $user = $request->user();
        $usulan = Usulan::where('id_wilayah', $user->id_wilayah)->findOrFail($id);

        $allowed = [
            StatusUsulan::KEWENANGAN_KELURAHAN->value,
            StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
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

                // Kembalikan status ke DIVERIFIKASI agar bisa diputuskan ulang
                $usulan->forceFill([
                    'status' => StatusUsulan::DIVERIFIKASI,
                    'sla_deadline' => null,
                ])->save();

                RiwayatStatus::create([
                    'id_usulan' => $usulan->id,
                    'status_lama' => $statusLama,
                    'status_baru' => StatusUsulan::DIVERIFIKASI->value,
                    'aktor' => $user->id,
                    'waktu' => now(),
                    'catatan' => "Keputusan diubah oleh " . label_kelurahan_lower() . " (koreksi human error).",
                ]);

                app(\App\Services\AuditService::class)->log(
                    \App\Enums\JenisAksi::UPDATE,
                    \App\Enums\EntitasAudit::USULAN,
                    $usulan->id,
                    ['status' => $statusLama],
                    ['status' => StatusUsulan::DIVERIFIKASI->value],
                    "Ubah keputusan oleh Kelurahan (Human Error)",
                );
            });

            return redirect()->route('operator.kelurahan.detail', $id)
                ->with('sukses', 'Keputusan berhasil diubah. Silakan putuskan ulang.');
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => 'Gagal mengubah keputusan: ' . $e->getMessage()]);
        }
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
                    'catatan' => "Ditolak " . label_kelurahan_lower() . ": {$validated['alasan']}",
                ]);

                // ✅ TAMBAHKAN INI: Notifikasi ke Warga
                try {
                    $warga = \App\Models\User::find($usulan->id_warga);
                    if ($warga) {
                        app(\App\Services\NotifikasiService::class)->kirim(
                            jenis: \App\Enums\JenisNotifikasi::USULAN_DITOLAK,
                            user: $warga,
                            usulan: $usulan,
                            data: [
                                'kode_ayo' => $usulan->kode_ayo,
                                'alasan' => str_replace('_', ' ', $validated['alasan']),
                                'catatan' => $validated['catatan'],
                            ],
                            url: route('cek-status.detail', $usulan->kode_ayo)
                        );
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Gagal kirim notifikasi penolakan ke warga: ' . $e->getMessage());
                }

                app(\App\Services\AuditService::class)->log(
                    \App\Enums\JenisAksi::TOLAK,
                    \App\Enums\EntitasAudit::USULAN,
                    $usulan->id,
                    ['status' => $statusLama->value],
                    [
                        'status' => \App\Enums\StatusUsulan::DITOLAK_KELURAHAN->value,
                        'alasan' => $validated['alasan'],
                    ],
                    "Ditolak kelurahan: {$validated['catatan']}",
                );
            });
        } catch (\Throwable $e) {
            return back()->withErrors(['tolak' => 'Gagal menolak: ' . $e->getMessage()]);
        }

        return redirect()->route('operator.kelurahan.antrean')
            ->with('sukses', 'Usulan ditolak.');
    }

    public function batalkanPenolakan(Request $request, int $id)
    {
        $user = $request->user();
        $usulan = Usulan::where('id_wilayah', $user->id_wilayah)->findOrFail($id);

        if (!in_array($usulan->status->value, ['DITOLAK_KELURAHAN'])) {
            return back()->withErrors(['error' => 'Hanya usulan yang ditolak Kelurahan yang bisa dibatalkan.']);
        }

        try {
            DB::transaction(function () use ($usulan, $user) {
                $statusLama = $usulan->status;

                // 1. Hapus data penolakan
                Penolakan::where('id_usulan', $usulan->id)->where('level', LevelPenolakan::KELURAHAN->value)->delete();

                // 2. Kembalikan status ke DIVERIFIKASI
                $usulan->forceFill([
                    'status' => StatusUsulan::DIVERIFIKASI,
                    // SLA bisa di-set ulang atau biarkan null (menunggu diteruskan)
                ])->save();

                // 3. Catat Riwayat
                RiwayatStatus::create([
                    'id_usulan' => $usulan->id,
                    'status_lama' => $statusLama->value,
                    'status_baru' => StatusUsulan::DIVERIFIKASI->value,
                    'aktor' => $user->id,
                    'waktu' => now(),
                    'catatan' => "Penolakan dibatalkan oleh " . label_kelurahan_lower() . ". Usulan dikembalikan ke antrean.",
                ]);

                // ✅ 4. TAMBAHKAN INI: Notifikasi ke Warga
                try {
                    $warga = \App\Models\User::find($usulan->id_warga);
                    if ($warga) {
                        app(\App\Services\NotifikasiService::class)->kirim(
                            jenis: \App\Enums\JenisNotifikasi::USULAN_PENOLAKAN_DIBATALKAN,
                            user: $warga,
                            usulan: $usulan,
                            data: [
                                'kode_ayo' => $usulan->kode_ayo,
                                'nama_kelurahan' => label_kelurahan() . ' ' . $usulan->wilayah?->nama,
                            ],
                            url: route('cek-status.detail', $usulan->kode_ayo)
                        );
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Gagal kirim notifikasi batal tolak: ' . $e->getMessage());
                }
            });

            return back()->with('sukses', 'Penolakan dibatalkan. Usulan kembali ke antrean verifikasi.');
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => 'Gagal membatalkan: ' . $e->getMessage()]);
        }
    }

    public function simpanKampung(Request $request)
    {
        if (! $this->isPeriodeAktif($this->getTahunSiklus())) {
            abort(403, 'Periode perencanaan tahun ini belum dibuka atau sudah ditutup.');
        }
        
        $user = $request->user();
        $tahun = $this->getTahunSiklus();

        // SESUAIKAN NAMA KOLOM DATABASE
        $validated = $request->validate([
            'id_kampung' => 'nullable|integer|exists:konsep_kampung,id',
            'nama_kampung' => 'required|string|max:150',
            'konsep_pembangunan' => 'nullable|string',
            'lokasi_prioritas' => 'nullable|string',
        ]);

        // Cari atau buat konsep kelurahan
        $konsep = KonsepKelurahan::where('id_wilayah', $user->id_wilayah)
            ->where('tahun_siklus', $tahun)
            ->first();

        // Guard: cegah edit saat terkunci (menunggu verifikasi Kemantren)
        if ($konsep) {
            $this->pastikanKonsepTidakTerkunci($konsep);
        }

        if (! $konsep) {
            $konsep = KonsepKelurahan::create([
                'tenant_id' => $user->tenant_id,
                'id_wilayah' => $user->id_wilayah,
                'tahun_siklus' => $tahun,
                'tema_utama' => '',
                'status' => 'DRAFT',
            ]);
        }

        if (! empty($validated['id_kampung'])) {
            $kampung = KonsepKampung::where('id', $validated['id_kampung'])
                ->where('id_konsep_kelurahan', $konsep->id)
                ->firstOrFail();

            $kampung->forceFill([
                'nama_kampung' => $validated['nama_kampung'],
                'konsep_pembangunan' => $validated['konsep_pembangunan'] ?? null,
                'lokasi_prioritas' => $validated['lokasi_prioritas'] ?? null,
            ])->save();

            return back()->with('sukses', label_kampung() . " \"{$kampung->nama_kampung}\" berhasil diperbarui.");
        }

        // Create
        $urutan = $konsep->kampung()->max('urutan') ?? 0;

        $kampung = KonsepKampung::create([
            'tenant_id' => $user->tenant_id,
            'id_konsep_kelurahan' => $konsep->id,
            'nama_kampung' => $validated['nama_kampung'],
            'konsep_pembangunan' => $validated['konsep_pembangunan'] ?? null,
            'lokasi_prioritas' => $validated['lokasi_prioritas'] ?? null,
            'urutan' => $urutan + 1,
        ]);

        return back()->with('sukses', label_kampung() . " \"{$kampung->nama_kampung}\" berhasil ditambahkan.");
    }

    public function hapusKampung(Request $request, int $id)
    {
        if (! $this->isPeriodeAktif($this->getTahunSiklus())) {
            abort(403, 'Periode perencanaan tahun ini belum dibuka atau sudah ditutup.');
        }
        
        $user = $request->user();
        $tahun = $this->getTahunSiklus();

        $konsep = KonsepKelurahan::where('id_wilayah', $user->id_wilayah)
            ->where('tahun_siklus', $tahun)
            ->firstOrFail();

        // Guard: cegah hapus saat terkunci (menunggu verifikasi Kemantren)
        $this->pastikanKonsepTidakTerkunci($konsep);

        $kampung = KonsepKampung::where('id', $id)
            ->where('id_konsep_kelurahan', $konsep->id)
            ->firstOrFail();

        $nama = $kampung->nama_kampung;
        $kampung->delete();

        return back()->with('sukses', label_kampung() . " \"{$nama}\" berhasil dihapus.");
    }

    public function cetakForm1(Request $request)
    {
        $user = auth()->user();
        $tahunAktif = $this->getTahunSiklus();
        $tahun = (int) $request->query('tahun', $tahunAktif);

        $konsep = KonsepKelurahan::with(['kampung', 'wilayah'])
            ->where('id_wilayah', $user->id_wilayah)
            ->where('tahun_siklus', $tahun)
            ->first();

        if (! $konsep) {
            abort(404, "Konsep tahun {$tahun} tidak ditemukan.");
        }

        $isPastYear = $tahun < $tahunAktif;
        $isFinal = $konsep->status === \App\Enums\StatusKonsep::DIVERIFIKASI_BAPPEDA;

        // Guard: hanya tahun lewat (arsip) atau final disetujui Bappeda
        if (! $isPastYear && ! $isFinal) {
            abort(403, 'Form 1 hanya bisa dicetak setelah Konsep disetujui final oleh Bappeda, atau untuk tahun yang sudah lewat.');
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
            'operator.kelurahan.pdf.form1',
            compact('user', 'konsep')
        )->setPaper('a4', 'landscape');

        return $pdf->stream('Form-1-' . $tahun . '-' . str_replace(' ', '-', $user->wilayah?->nama) . '.pdf');
    }

    public function cetakForm2()
    {
        $user = auth()->user();
        $statusValid = [
            \App\Enums\StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
            \App\Enums\StatusUsulan::KEWENANGAN_KELURAHAN->value,
            \App\Enums\StatusUsulan::KEWENANGAN_KECAMATAN->value,
            \App\Enums\StatusUsulan::DITERUSKAN_KE_SKPD->value,
            \App\Enums\StatusUsulan::DITINDAKLANJUTI->value,
            \App\Enums\StatusUsulan::DITANGGAPI_BELUM_TINDAK->value,
        ];

        $allUsulans = Usulan::with(['itemKamus.kategori', 'penerusanSkpd.skpd', 'keputusanKewenangan'])
            ->where('id_wilayah', $user->id_wilayah)
            ->whereIn('status', $statusValid)
            ->orderBy('id_item_kamus')
            ->orderBy('created_at')
            ->get();

        // ✅ PERBAIKAN: Pisahkan berdasarkan Sumber Pembiayaan
        // Masuk Bagian I (Wilayah) JIKA ada biaya di kolom Kelurahan
        $usulanWilayah = $allUsulans->filter(function ($u) {
            return ($u->pembiayaan_kelurahan ?? 0) > 0;
        });

        // Masuk Bagian II (Perangkat Daerah/Kemantren) JIKA ada biaya di kolom PD atau Lain-lain
        $usulanPd = $allUsulans->filter(function ($u) {
            return ($u->pembiayaan_pd ?? 0) > 0 || ($u->pembiayaan_lain ?? 0) > 0;
        });

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('operator.kelurahan.pdf.form2', compact('usulanWilayah', 'usulanPd', 'user'))
            ->setPaper('a4', 'landscape');
            
        return $pdf->stream('Form-2-' . str_replace(' ', '-', $user->wilayah?->nama) . '.pdf');
    }

    public function cetakForm22()
    {
        $user = auth()->user();
        
        // Ambil usulan Luar Pagu (Bagian III)
        $usulanLuarPagu = Usulan::with(['itemKamus', 'penerusanSkpd.skpd'])
            ->where('id_wilayah', $user->id_wilayah)
            ->where('tahun_siklus', tahun_siklus_aktif())
            ->where('is_luar_pagu', true)
            ->get();

        // Ambil usulan Luar Kamus (Bagian IV) - Pastikan BUKAN Luar Pagu
        $usulanLuarKamus = Usulan::with(['penerusanSkpd.skpd'])
            ->where('id_wilayah', $user->id_wilayah)
            ->where('tahun_siklus', tahun_siklus_aktif())
            ->whereNull('id_item_kamus')
            ->where('is_luar_pagu', false)
            ->get();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('operator.kelurahan.pdf.form2-2', compact('usulanLuarPagu', 'usulanLuarKamus', 'user'))
            ->setPaper('a4', 'landscape');

        return $pdf->stream('Form-2.2-' . str_replace(' ', '-', $user->wilayah?->nama) . '.pdf');
    }

    public function statistik()
    {
        $idWilayah = auth()->user()->id_wilayah;
        $usulans = Usulan::where('id_wilayah', $idWilayah)->get();

        $stats = [
            'total' => $usulans->count(),
            'anggaran' => $usulans->sum(fn ($u) => ($u->pembiayaan_kelurahan ?? 0) + ($u->pembiayaan_pd ?? 0) + ($u->pembiayaan_lain ?? 0)),
        ];

        // Data Chart
        $statusData = $usulans->groupBy('status.value')->map->count();
        
        return view('operator.kelurahan.statistik', compact('stats', 'statusData'));
    }

    public function kembalikanWarga(Request $request, $id)
    {
        // Validasi input wajib diisi
        $request->validate([
            'catatan' => 'required|string|min:10|max:500',
        ], [
            'catatan.required' => 'Alasan perbaikan wajib diisi agar warga tahu apa yang harus diperbaiki.',
            'catatan.min' => 'Alasan minimal 10 karakter.',
        ]);
    
        $usulan = \App\Models\Usulan::where('id_wilayah', auth()->user()->id_wilayah)->findOrFail($id);
        
        if (!in_array($usulan->status->value, ['USULAN_BARU', 'DIVERIFIKASI'])) {
            return back()->withErrors(['error' => 'Usulan tidak dalam status yang bisa dikembalikan.']);
        }
    
        $statusLama = $usulan->status;
    
        try {
            \DB::beginTransaction();
    
            // 1. Update Status Usulan
            $usulan->update([
                'status' => \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_WARGA,
                'sla_deadline' => null, // Hentikan SLA karena menunggu warga
            ]);
    
            // 2. Catat di Riwayat Status
            \App\Models\RiwayatStatus::create([
                'id_usulan' => $usulan->id,
                'status_lama' => $statusLama->value,
                'status_baru' => \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_WARGA->value,
                'aktor' => auth()->id(),
                'waktu' => now(),
                'catatan' => "Dikembalikan ke Warga: " . $request->catatan,
            ]);
    
            // 3. Kirim Notifikasi ke Warga
            \App\Models\Notifikasi::create([
                'id_user' => $usulan->id_warga,
                'id_usulan' => $usulan->id,
                'jenis' => 'USULAN_DIKEMBALIKAN',
                'pesan' => "Usulan {$usulan->kode_ayo} dikembalikan oleh Kelurahan. Alasan: " . $request->catatan,
                'url' => route('warga.beranda'),
                'kanal' => 'IN_APP',
                'terkirim_pada' => now(),
            ]);
    
            \DB::commit();
    
            return back()->with('sukses', 'Usulan berhasil dikembalikan ke warga.');
        } catch (\Throwable $e) {
            \DB::rollBack();
            \Log::error('Gagal kembalikan ke warga: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Terjadi kesalahan sistem.']);
        }
    }

    public function jawabPertanyaan(Request $request, $usulanId, $pertanyaanId)
    {
        $usulan = \App\Models\Usulan::where('id_wilayah', auth()->user()->id_wilayah)->findOrFail($usulanId);
        $pertanyaan = \App\Models\PertanyaanProgres::where('id_usulan', $usulan->id)->findOrFail($pertanyaanId);

        // SANITASI HTML dari Quill
        $jawabanClean = trim(strip_tags(
            (string) $request->input('jawaban', ''),
            '<p><br><strong><b><em><i><u><s><ul><ol><li><blockquote>'
        ));

        if (mb_strlen(strip_tags($jawabanClean)) < 5) {
            return back()
                ->withErrors(['jawaban' => 'Jawaban minimal 5 karakter.'])
                ->withInput();
        }

        $request->merge(['jawaban' => $jawabanClean]);
        $request->validate(['jawaban' => 'required|string|min:5']);

        // FIX: simpan dijawab_oleh juga
        $pertanyaan->update([
            'jawaban' => $request->jawaban,
            'dijawab_oleh' => auth()->id(),
            'dijawab_pada' => now(),
        ]);

        try {
            \App\Models\Notifikasi::create([
                'id_user' => $usulan->id_warga,
                'id_usulan' => $usulan->id,
                'jenis' => 'PERTANYAAN_DIJAWAB',
                'pesan' => "Pertanyaan Anda terkait usulan {$usulan->kode_ayo} telah dijawab oleh Petugas.",
                'url' => route('cek-status.detail', $usulan->kode_ayo),
                'kanal' => 'IN_APP',
                'terkirim_pada' => now(),
            ]);
        } catch (\Throwable $e) {
            \Log::warning('Gagal kirim notifikasi jawaban', ['error' => $e->getMessage()]);
        }

        return back()->with('sukses', 'Jawaban berhasil dikirim ke warga.');
    }

    public function petaUsulanIframe($id)
    {
        $user = auth()->user();
        $usulan = Usulan::where('id_wilayah', $user->id_wilayah)->findOrFail($id);

        $lokasiWkt = \Illuminate\Support\Facades\DB::table('usulan')
            ->where('id', $usulan->id)
            ->select(\Illuminate\Support\Facades\DB::raw('COALESCE(ST_AsText(lokasi_pekerjaan), ST_AsText(lokasi_pelapor)) as wkt'))
            ->value('wkt');

        return view('operator.kelurahan.map-iframe', compact('lokasiWkt'));
    }

    public function petaFormIframe()
    {
        // Hanya merender HTML peta kosong tanpa layout
        return view('operator.kelurahan.map-form-iframe');
    }

    public function simpanInisiatif(Request $request)
    {
        $user = $request->user();
        $tahun = tahun_siklus_aktif();

        $validated = $request->validate([
            'sumber_usulan' => 'required|in:KELURAHAN,KECAMATAN,POKIR',
            'nama_dprd' => 'nullable|string|max:150',
            'is_luar_kamus' => 'nullable|boolean',
            'nama_item_manual' => 'required_if:is_luar_kamus,true|nullable|string|max:255',
            'id_item_kamus' => 'required_if:is_luar_kamus,false|nullable|exists:item_kamus_usulan,id',
            'permasalahan' => 'required|string|min:10',
            'lokasi_pekerjaan_teks' => 'required|string|max:255',
            'lokasi_pelapor' => 'required|string',
            'volume_nilai' => 'required|numeric|min:1',
            'volume_satuan' => 'required|string|max:50',
            'uraian_kelompok_sasaran' => 'required|string|min:5',
            'sasaran_miskin' => 'nullable|boolean',
            'sasaran_difabel' => 'nullable|boolean',
            'sasaran_anak' => 'nullable|boolean',
            'sasaran_perempuan' => 'nullable|boolean',
            'sasaran_lansia' => 'nullable|boolean',
            'pembiayaan_kelurahan' => 'nullable|numeric|min:0',
            'pembiayaan_pd' => 'nullable|numeric|min:0',
            'pembiayaan_lain' => 'required_if:is_luar_kamus,true|nullable|numeric|min:1',
            'kewenangan_override' => 'nullable|in:KELURAHAN,KECAMATAN,SKPD,KOTA',
            'id_skpd_override' => 'nullable|exists:skpd,id',
            'is_luar_pagu' => 'nullable|boolean',
        ]);

        $item = $validated['id_item_kamus'] ? \App\Models\ItemKamusUsulan::find($validated['id_item_kamus']) : null;

        // 1. Tentukan Kewenangan
        $kewenangan = \App\Enums\Kewenangan::KELURAHAN;
        $idSkpd = null;

        $biayaKel = $request->pembiayaan_kelurahan ?? 0;
        $biayaPd = $request->pembiayaan_pd ?? 0;

        if ($request->filled('kewenangan_override')) {
            $kewenangan = \App\Enums\Kewenangan::from($request->kewenangan_override);
            $idSkpd = $request->id_skpd_override;
        } elseif ($biayaKel > 0 && $biayaPd == 0) {
            $kewenangan = \App\Enums\Kewenangan::KELURAHAN;
        } elseif ($item) { // Hanya cek kamus jika item ada
            $kriteria = $item->kriteria()->where('is_default', true)->first() ?? $item->kriteria()->first();
            if ($kriteria) {
                $kewenangan = $kriteria->kewenangan_hasil;
                $idSkpd = $kriteria->id_skpd_pelaksana;
            }
        }

        try {
            DB::transaction(function () use ($user, $validated, $tahun, $item, $kewenangan, $idSkpd, $request) {
                $kodeAyo = 'AYO-' . strtoupper(substr(app('tenant')->kode_tenant ?? 'YOG', 0, 3)) . '-' . $tahun . '-' . strtoupper(substr(uniqid(), -5));
                
                $statusAwal = match($kewenangan) {
                    \App\Enums\Kewenangan::KELURAHAN => StatusUsulan::KEWENANGAN_KELURAHAN,
                    \App\Enums\Kewenangan::KECAMATAN => StatusUsulan::KEWENANGAN_KECAMATAN,
                    \App\Enums\Kewenangan::SKPD => StatusUsulan::DITERUSKAN_KE_SKPD,
                    \App\Enums\Kewenangan::KOTA => StatusUsulan::MASUK_REKAP_KOTA,
                    default => StatusUsulan::KEWENANGAN_KELURAHAN,
                };

                $usulan = Usulan::create([
                    'tenant_id' => $user->tenant_id,
                    'kode_ayo' => $kodeAyo,
                    'tahun_siklus' => $tahun,
                    'id_warga' => null,
                    'id_wilayah' => $user->id_wilayah,
                    'sumber_usulan' => $validated['sumber_usulan'],
                    'id_item_kamus' => $item?->id,
                    'nama_item_manual' => $request->is_luar_kamus ? $validated['nama_item_manual'] : null,
                    'id_kategori_item' => $item?->id_kategori_item,
                    'permasalahan' => $validated['permasalahan'],
                    'contact_person' => $validated['nama_dprd'] ?? $user->name,
                    'contact_hp' => $user->no_hp,
                    'lokasi_pekerjaan_teks' => $validated['lokasi_pekerjaan_teks'],
                    'volume_nilai' => $validated['volume_nilai'],
                    'volume_satuan' => $validated['volume_satuan'],
                    'volume_teks' => $validated['volume_nilai'] . ' ' . $validated['volume_satuan'],
                    'uraian_kelompok_sasaran' => $validated['uraian_kelompok_sasaran'],
                    'sasaran_miskin' => $validated['sasaran_miskin'] ?? false,
                    'sasaran_difabel' => $validated['sasaran_difabel'] ?? false,
                    'sasaran_anak' => $validated['sasaran_anak'] ?? false,
                    'sasaran_perempuan' => $validated['sasaran_perempuan'] ?? false,
                    'sasaran_lansia' => $validated['sasaran_lansia'] ?? false,
                    'pembiayaan_kelurahan' => $validated['pembiayaan_kelurahan'] ?? 0,
                    'pembiayaan_pd' => $validated['pembiayaan_pd'] ?? 0,
                    'pembiayaan_lain' => $validated['pembiayaan_lain'] ?? 0,
                    'status' => $statusAwal,
                    'is_luar_pagu' => $request->boolean('is_luar_pagu'),
                ]);

                DB::statement("UPDATE usulan SET lokasi_pelapor = ST_GeomFromText(?, 4326) WHERE id = ?", [$validated['lokasi_pelapor'], $usulan->id]);
                
                if ($item) {
                    $usulan->applySnapshotFromKamus($item);
                }

                \App\Models\UsulanKeputusanKewenangan::create([
                    'id_usulan' => $usulan->id,
                    'id_item_kamus' => $item?->id,
                    'id_kriteria' => null,
                    'kewenangan' => $kewenangan->value,
                    'id_skpd_tujuan' => $idSkpd,
                    'diputuskan_oleh' => $user->id,
                    'diputuskan_pada' => now(),
                    'catatan' => $request->is_luar_kamus ? 'Usulan Luar Kamus (Auto-routing)' : 'Usulan Inisiatif / Pokir (Auto-routing)',
                ]);

                if ($kewenangan === \App\Enums\Kewenangan::SKPD && $idSkpd) {
                    $skpd = \App\Models\Skpd::find($idSkpd);
                    if ($skpd) {
                        app(\App\Services\PenerusanService::class)->teruskan(
                            $usulan->fresh(), $skpd, $user, 
                            'Diteruskan otomatis dari Usulan Inisiatif/Pokir'
                        );
                    }
                }

                if ($kewenangan === \App\Enums\Kewenangan::KOTA) {
                    app(\App\Services\RekapService::class)->tandaiMasukRekap(
                        $usulan->fresh(),
                        \App\Enums\AlasanMasukRekap::KEWENANGAN_KOTA,
                        $user,
                        'Diteruskan langsung dari Usulan Inisiatif/Pokir'
                    );
                }
            });

            return response()->json([
                'success' => true, 
                'redirect_url' => route('operator.kelurahan.semua'),
                'message' => 'Usulan berhasil disimpan.'
            ]);
        } catch (\Throwable $e) {
            \Log::error('Gagal simpan inisiatif: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function updateInisiatif(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'usulan_id' => 'required|exists:usulan,id',
            'sumber_usulan' => 'required|in:KELURAHAN,KECAMATAN,POKIR',
            'nama_dprd' => 'nullable|string|max:150',
            'is_luar_kamus' => 'nullable|boolean',
            'nama_item_manual' => 'required_if:is_luar_kamus,true|nullable|string|max:255',
            'id_item_kamus' => 'required_if:is_luar_kamus,false|nullable|exists:item_kamus_usulan,id',
            'permasalahan' => 'required|string|min:10',
            'lokasi_pekerjaan_teks' => 'required|string|max:255',
            'lokasi_pelapor' => 'required|string',
            'volume_nilai' => 'required|numeric|min:1',
            'volume_satuan' => 'required|string|max:50',
            'uraian_kelompok_sasaran' => 'required|string|min:5',
            'sasaran_miskin' => 'nullable|boolean',
            'sasaran_difabel' => 'nullable|boolean',
            'sasaran_anak' => 'nullable|boolean',
            'sasaran_perempuan' => 'nullable|boolean',
            'sasaran_lansia' => 'nullable|boolean',
            'pembiayaan_kelurahan' => 'nullable|numeric|min:0',
            'pembiayaan_pd' => 'nullable|numeric|min:0',
            'pembiayaan_lain' => 'required_if:is_luar_kamus,true|nullable|numeric|min:0',
            'kewenangan_override' => 'nullable|in:KELURAHAN,KECAMATAN,SKPD,KOTA',
            'id_skpd_override' => 'nullable|exists:skpd,id',
            'is_luar_pagu' => 'nullable|boolean',
        ]);

        $usulan = Usulan::where('id_wilayah', $user->id_wilayah)->findOrFail($validated['usulan_id']);
        
        // Cek guard: Jangan izinkan edit jika sudah diproses SKPD
        if ($usulan->status === StatusUsulan::DITERUSKAN_KE_SKPD) {
            $penerusan = $usulan->penerusanSkpd()->orderByDesc('urutan')->first();
            if ($penerusan && $penerusan->status_tanggapan !== 'MENUNGGU') {
                return response()->json(['success' => false, 'message' => 'SKPD sudah menanggapi usulan ini. Tidak bisa diedit.'], 403);
            }
        }

        $item = $validated['id_item_kamus'] ? \App\Models\ItemKamusUsulan::find($validated['id_item_kamus']) : null;

        try {
            DB::transaction(function () use ($usulan, $validated, $user, $item, $request) {
                // 1. Update data dasar
                $usulan->update([
                    'sumber_usulan' => $validated['sumber_usulan'],
                    'id_item_kamus' => $item?->id,
                    'nama_item_manual' => $request->is_luar_kamus ? $validated['nama_item_manual'] : null,
                    'id_kategori_item' => $item?->id_kategori_item,
                    'permasalahan' => $validated['permasalahan'],
                    'contact_person' => $validated['nama_dprd'] ?? $user->name,
                    'lokasi_pekerjaan_teks' => $validated['lokasi_pekerjaan_teks'],
                    'volume_nilai' => $validated['volume_nilai'],
                    'volume_satuan' => $validated['volume_satuan'],
                    'volume_teks' => $validated['volume_nilai'] . ' ' . $validated['volume_satuan'],
                    'uraian_kelompok_sasaran' => $validated['uraian_kelompok_sasaran'],
                    'sasaran_miskin' => $validated['sasaran_miskin'] ?? false,
                    'sasaran_difabel' => $validated['sasaran_difabel'] ?? false,
                    'sasaran_anak' => $validated['sasaran_anak'] ?? false,
                    'sasaran_perempuan' => $validated['sasaran_perempuan'] ?? false,
                    'sasaran_lansia' => $validated['sasaran_lansia'] ?? false,
                    'pembiayaan_kelurahan' => $validated['pembiayaan_kelurahan'] ?? 0,
                    'pembiayaan_pd' => $validated['pembiayaan_pd'] ?? 0,
                    'pembiayaan_lain' => $validated['pembiayaan_lain'] ?? 0,
                    'is_luar_pagu' => $request->boolean('is_luar_pagu'),
                ]);

                // 2. Update Koordinat
                DB::statement("UPDATE usulan SET lokasi_pelapor = ST_GeomFromText(?, 4326) WHERE id = ?", [$validated['lokasi_pelapor'], $usulan->id]);
                
                // 3. Update Snapshot
                if ($item) {
                    $usulan->applySnapshotFromKamus($item);
                }

                // 4. Reset Keputusan Kewenangan Lama (Hapus)
                \App\Models\UsulanKeputusanKewenangan::where('id_usulan', $usulan->id)->delete();
                // Hapus juga penerusan SKPD lama jika ada
                \App\Models\PenerusanSkpd::where('id_usulan', $usulan->id)->delete();

                // 5. Tentukan Kewenangan Baru (Sama seperti simpanInisiatif)
                $kewenangan = \App\Enums\Kewenangan::KELURAHAN;
                $idSkpd = null;
                $biayaKel = $validated['pembiayaan_kelurahan'] ?? 0;
                $biayaPd = $validated['pembiayaan_pd'] ?? 0;

                if ($request->filled('kewenangan_override')) {
                    $kewenangan = \App\Enums\Kewenangan::from($request->kewenangan_override);
                    $idSkpd = $request->id_skpd_override;
                } elseif ($biayaKel > 0 && $biayaPd == 0) {
                    $kewenangan = \App\Enums\Kewenangan::KELURAHAN;
                } elseif ($item) {
                    $kriteria = $item->kriteria()->where('is_default', true)->first() ?? $item->kriteria()->first();
                    if ($kriteria) {
                        $kewenangan = $kriteria->kewenangan_hasil;
                        $idSkpd = $kriteria->id_skpd_pelaksana;
                    }
                }

                $statusBaru = match($kewenangan) {
                    \App\Enums\Kewenangan::KELURAHAN => StatusUsulan::KEWENANGAN_KELURAHAN,
                    \App\Enums\Kewenangan::KECAMATAN => StatusUsulan::KEWENANGAN_KECAMATAN,
                    \App\Enums\Kewenangan::SKPD => StatusUsulan::DITERUSKAN_KE_SKPD,
                    \App\Enums\Kewenangan::KOTA => StatusUsulan::MASUK_REKAP_KOTA,
                    default => StatusUsulan::KEWENANGAN_KELURAHAN,
                };

                $usulan->update(['status' => $statusBaru]);

                // 6. Buat Keputusan Kewenangan Baru
                \App\Models\UsulanKeputusanKewenangan::create([
                    'id_usulan' => $usulan->id,
                    'id_item_kamus' => $item?->id,
                    'id_kriteria' => null,
                    'kewenangan' => $kewenangan->value,
                    'id_skpd_tujuan' => $idSkpd,
                    'diputuskan_oleh' => $user->id,
                    'diputuskan_pada' => now(),
                    'catatan' => 'Usulan diedit via Wizard (Update)',
                ]);

                // 7. Jika SKPD, buat Penerusan Baru
                if ($kewenangan === \App\Enums\Kewenangan::SKPD && $idSkpd) {
                    $skpd = \App\Models\Skpd::find($idSkpd);
                    if ($skpd) {
                        app(\App\Services\PenerusanService::class)->teruskan(
                            $usulan->fresh(), $skpd, $user, 
                            'Diteruskan otomatis setelah edit wizard'
                        );
                    }
                }

                if ($kewenangan === \App\Enums\Kewenangan::KOTA) {
                    app(\App\Services\RekapService::class)->tandaiMasukRekap(
                        $usulan->fresh(),
                        \App\Enums\AlasanMasukRekap::KEWENANGAN_KOTA,
                        $user,
                        'Diteruskan langsung dari edit inisiatif/pokir'
                    );
                }
            });

            return response()->json([
                'success' => true, 
                'redirect_url' => route('operator.kelurahan.semua'),
                'message' => 'Usulan berhasil diperbarui.'
            ]);
        } catch (\Throwable $e) {
            \Log::error('Gagal update inisiatif: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}