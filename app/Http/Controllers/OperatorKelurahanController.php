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

    private function getTahunSiklus(): int
    {
        return tahun_siklus_aktif();
    }

    private function pastikanKonsepTidakTerkunci(KonsepKelurahan $konsep): void
    {
        if ($konsep->status === StatusKonsep::DRAFT) {
            return;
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
        $isAdmin = $user->role === \App\Enums\Role::ADMIN;

        $baseQuery = Usulan::query();
        if (! $isAdmin) {
            $baseQuery->where('id_wilayah', $user->id_wilayah);
        }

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

        $query = Usulan::with(['warga', 'itemKamus', 'wilayah', 'kampung']);
        if (! $isAdmin) {
            $query->where('id_wilayah', $user->id_wilayah);
        }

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
        $kampung_id = $request->query('kampung_id');
        $isAdmin = $user->role === \App\Enums\Role::ADMIN;

        $query = Usulan::with(['warga', 'itemKamus', 'wilayah', 'kampung'])
            ->orderByDesc('created_at');

        if (! $isAdmin) {
            $query->where('id_wilayah', $user->id_wilayah);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('kode_ayo', 'ilike', "%{$search}%")
                  ->orWhere('permasalahan', 'ilike', "%{$search}%");
            });
        }

        if ($status) {
            $query->where('status', $status);
        }
        
        if ($kampung_id) {
            $query->where('id_kampung', $kampung_id);
        }

        $usulan = $query->paginate(20)->withQueryString();

        // ✅ 1. Query Dasar untuk Statistik (Tambahkan Filter Tahun Siklus)
        $statsQuery = Usulan::query()->where('tahun_siklus', tahun_siklus_aktif());
        if (! $isAdmin) {
            $statsQuery->where('id_wilayah', $user->id_wilayah);
        }

        // ✅ 2. Ambil Data Pagu Kelurahan (Berdasarkan Mode Aktif)
        $konfigurasi = \App\Models\KonfigurasiSiklus::where('tahun_siklus', tahun_siklus_aktif())->first();
        $modeAktif = $konfigurasi->mode_pagu ?? 'sama_rata';

        $paguGlobal = \App\Models\PaguKelurahan::where('tahun_siklus', tahun_siklus_aktif())
            ->whereNull('id_wilayah')
            ->first();

        $paguSpesifik = \App\Models\PaguKelurahan::where('tahun_siklus', tahun_siklus_aktif())
            ->where('id_wilayah', $user->id_wilayah)
            ->first();

        // ✅ Logika Baru: Baca berdasarkan mode yang aktif di database
        if ($modeAktif === 'sama_rata') {
            $paguNominal = $paguGlobal ? $paguGlobal->nominal : 0;
        } else {
            $paguNominal = $paguSpesifik ? $paguSpesifik->nominal : 0;
        }

        // ✅ 3. Susun Stats
        $stats = [
            'total' => (clone $statsQuery)->count(),
            'estimasi_total' => (clone $statsQuery)->sum(
                \Illuminate\Support\Facades\DB::raw("
                    CASE
                        WHEN sumber_usulan = 'WARGA'
                            THEN COALESCE(estimasi_harga_warga, 0)
                        WHEN sumber_usulan IN ('KELURAHAN', 'KECAMATAN')
                            THEN COALESCE(estimasi_harga_operator, 0)
                        ELSE 0
                    END
                ")
            ), 
            
            // HANYA menjumlahkan pembiayaan_kelurahan (Kategori I)
            'anggaran' => (clone $statsQuery)->sum('pembiayaan_kelurahan'), 
            
            // Tambahkan data pagu
            'pagu' => $paguNominal,
        ];

        $allItems = ItemKamusUsulan::with('kategori')
            ->where('tahun_kamus', tahun_siklus_aktif())
            ->where('aktif', true)
            ->orderBy('kode')
            ->get();

        $allSkpd = Skpd::orderBy('nama')->get();

        $kampungs = \App\Models\Wilayah::where('tenant_id', $user->tenant_id)
            ->where('level', 'KAMPUNG')
            ->where('id_induk', $user->id_wilayah)
            ->orderBy('nama')
            ->get();

        $kodeTenant = strtolower(app()->bound('tenant') ? app('tenant')->kode_tenant : 'yog');
        $urlGeoKelurahan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kelurahan.geojson']);
        $urlGeoKecamatan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kecamatan.geojson']);
        $urlGeoKampung = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kampung.geojson']);

        $dprList = \App\Models\User::where('role', \App\Enums\Role::DPR)->orderBy('name')->get();

        $kampungList = \App\Models\Wilayah::where('level', 'KAMPUNG')
            ->where('id_induk', $user->id_wilayah)
            ->orderBy('nama')->get();

        return view('operator.kelurahan.semua', compact(
            'usulan', 'stats', 'search', 'status', 'kampung_id', 'kampungs', 
            'allItems', 'allSkpd', 'urlGeoKampung', 'urlGeoKelurahan', 'urlGeoKecamatan', 
            'dprList', 'kampungList'
        ));
    }

    private function isPeriodeAktif(int $tahun): bool
    {
        if ($tahun !== $this->getTahunSiklus()) {
            return false;
        }
        $konfig = \App\Models\KonfigurasiSiklus::where('tahun_siklus', $tahun)->first();
        if (! $konfig) {
            return true;
        }
        $now = now();
        if ($konfig->window_mulai && $now->lt($konfig->window_mulai)) return false;
        if ($konfig->window_akhir && $now->gt($konfig->window_akhir)) return false;
        return true;
    }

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

        // ✅ TAMBAHKAN FILTER asal_permintaan agar Kelurahan tidak melihat permintaan yang masih di Kecamatan
                $permintaanAktif = $konsep
            ? $konsep->permintaanPerbaikan
                ->where('asal_permintaan', '!=', 'BAPPEDA')
                ->whereIn('status', [
                    StatusPermintaanKonsep::MENUNGGU,
                    StatusPermintaanKonsep::SEDANG_DIPERBAIKI,
                ])
            : collect();

        // ✅ Variabel yang sempat terhapus, kita kembalikan di sini
        $latestRequest = $konsep
            ? $konsep->permintaanPerbaikan->sortByDesc('diminta_pada')->first()
            : null;

        $permintaanMenungguVerifikasi = $konsep
            ? $konsep->permintaanPerbaikan
                ->where('asal_permintaan', '!=', 'BAPPEDA')
                ->where('status', \App\Enums\StatusPermintaanKonsep::DIPERBAIKI)
                ->sortByDesc('selesai_pada')
                ->first()
            : null;

        $isLocked = $konsep
            && $konsep->status !== \App\Enums\StatusKonsep::DRAFT
            && $permintaanAktif->isEmpty();

        $isReadonly = ! $isTahunAktif || ! $periodeAktif || $isLocked;

        // ✅ TAMBAHAN: Ambil daftar Kampung untuk dropdown
        $kampungs = \App\Models\Wilayah::where('tenant_id', $user->tenant_id)
            ->where('level', 'KAMPUNG')
            ->where('id_induk', $user->id_wilayah)
            ->where('aktif', true)
            ->orderBy('nama')
            ->get();

        return view('operator.kelurahan.konsep', compact(
            'konsep', 'permintaanAktif', 'tahun', 'tahunAktif',
            'isTahunAktif', 'periodeAktif', 'isLocked', 'isReadonly', 'latestRequest', 'kampungs' // <-- Tambah $kampungs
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

        if (empty($konsep->tema_utama) || empty($konsep->lokasi_prioritas_utama)) {
            return back()->withErrors(['error' => 'Tema Utama dan Lokasi Prioritas wajib diisi sebelum diajukan ke ' . label_wilayah() . '.']);
        }

        $konsep->update([
            'status' => \App\Enums\StatusKonsep::DISEPAKATI_FORUM,
            'disepakati_forum_pada' => now(),
        ]);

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
                    'pesan' => label_kelurahan() . " {$konsep->wilayah->nama} telah menyepakati Konsep Pembangunan di forum. Mohon verifikasi.",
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

        // ✅ TAMBAHKAN INI: Cegah Kelurahan memproses jika asalnya masih dari BAPPEDA
        if ($permintaan->asal_permintaan === 'BAPPEDA') {
            return back()->withErrors(['error' => 'Permintaan ini masih di periksa oleh ' . label_wilayah() . '. Harap tunggu diteruskan.']);
        }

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

            // ✅ TAMBAHKAN INI: Kembalikan status konsep ke meja Kecamatan
            $konsepInduk = $permintaan->konsepKelurahan;
            if ($konsepInduk) {
                $konsepInduk->update([
                    'status' => \App\Enums\StatusKonsep::DISEPAKATI_FORUM,
                    'disepakati_forum_pada' => now(), // Reset waktu kesepakatan
                ]);
            }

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

        if ($permintaan->asal_permintaan === 'BAPPEDA') {
            try {
                $bappedaUsers = \App\Models\User::where('role', \App\Enums\Role::BAPPEDA)->get();
                foreach ($bappedaUsers as $op) {
                    \App\Models\Notifikasi::create([
                        'id_user' => $op->id,
                        'id_usulan' => null,
                        'jenis' => 'KONSEP_PERBAIKAN_DIKIRIM',
                        'pesan' => label_kelurahan() . " {$permintaan->konsepKelurahan?->wilayah?->nama} telah mengirim perbaikan konsep. Mohon di-review.",
                        'url' => route('operator.bappeda.konsep.detail', $permintaan->id_konsep_kelurahan),
                        'kanal' => 'IN_APP',
                        'terkirim_pada' => now(),
                    ]);
                }
            } catch (\Throwable $e) {
                \Log::warning('Gagal kirim notifikasi perbaikan ke Bappeda: ' . $e->getMessage());
            }
        }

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
        $isAdmin = $user->role === \App\Enums\Role::ADMIN;

        $query = Usulan::with([
            'warga', 'itemKamus.kategori', 'wilayah.induk',
            'rekomendasiAi.itemKamus.kategori',
            'keputusanKewenangan.kriteria',
            'riwayatStatus',
            'penerusanSkpd.skpd',
            'penolakan',
        ]);

        if (! $isAdmin) {
            $query->where('id_wilayah', $user->id_wilayah);
        }

        $usulan = $query->findOrFail($id);

        $allItems = ItemKamusUsulan::with('kategori')
            ->where('tahun_kamus', $usulan->tahun_siklus)
            ->where('aktif', true)
            ->orderBy('nama_item')
            ->get();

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

        $canProcess = ! $isAdmin && in_array($usulan->status->value, [
            StatusUsulan::USULAN_BARU->value,
            StatusUsulan::DIVERIFIKASI->value,
            StatusUsulan::DIKEMBALIKAN_KE_KELURAHAN->value,
        ]);

        $bisaUbahKeputusan = false;
        if (! $isAdmin && in_array($usulan->status->value, [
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

        $pertanyaanProgres = $usulan->pertanyaanProgres()->orderByDesc('diajukan_pada')->get();

        $usulan->wkt = \Illuminate\Support\Facades\DB::table('usulan')->where('id', $usulan->id)
            ->select(\Illuminate\Support\Facades\DB::raw('ST_AsText(COALESCE(lokasi_pekerjaan, lokasi_pelapor)) as wkt'))
            ->value('wkt');
        $editUsulanData = $usulan->toArray();
        $editUsulanData['sumber_usulan'] = $usulan->sumber_usulan?->value ?? 'WARGA';
        
        $keputusanTerkini = $usulan->keputusanKewenangan()
            ->orderByDesc('diputuskan_pada')
            ->first();
        
        $editUsulanData['kewenangan_terkini'] = $keputusanTerkini?->kewenangan?->value;

        $kodeTenant = strtolower(app()->bound('tenant') ? app('tenant')->kode_tenant : 'yog');
        $urlGeoKelurahan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kelurahan.geojson']);
        $urlGeoKecamatan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kecamatan.geojson']);
        $urlGeoKampung = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kampung.geojson']);

        $namaKampung = $usulan->kampung?->nama ?? '';
        // ✅ TAMBAHKAN INI UNTUK MENGAMBIL DATA KAMPUNG
        $user = $request->user();
        $kampungList = \App\Models\Wilayah::where('level', 'KAMPUNG')
            ->where('id_induk', $user->id_wilayah) // Mengambil kampung di bawah kelurahan user
            ->orderBy('nama')
            ->get();

        $dprList = \App\Models\User::where('role', \App\Enums\Role::DPR)->orderBy('name')->get();

        return view('operator.kelurahan.detail', compact(
            'usulan', 'allItems', 'kriteriaByItem', 'allSkpd', 'canProcess',
            'pertanyaanProgres', 'bisaUbahKeputusan', 'editUsulanData', 'urlGeoKelurahan', 'urlGeoKecamatan',
            'urlGeoKampung', 'namaKampung', 'dprList', 'kampungList',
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

        $rules = [
            'id_item_kamus' => 'required|exists:item_kamus_usulan,id',
            'mode' => 'required|in:kriteria,manual',
            'catatan' => 'nullable|string|max:500',
            'pembiayaan_kelurahan' => 'nullable|numeric|min:0',
            'pembiayaan_pd' => 'nullable|numeric|min:0',
            'pembiayaan_lain' => 'nullable|numeric|min:0',
            'uraian_kelompok_sasaran' => 'required|string|min:5',
            'manfaat' => 'required|string|min:5',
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

        $totalPembiayaan = ($validated['pembiayaan_kelurahan'] ?? 0) + ($validated['pembiayaan_pd'] ?? 0) + ($validated['pembiayaan_lain'] ?? 0);
        if ($totalPembiayaan <= 0) {
            return back()->withErrors(['pembiayaan_kelurahan' => 'Minimal salah satu dari Pembiayaan ' . label_kelurahan() . '/PD/Lain-lain harus diisi lebih dari 0.'])->withInput();
        }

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
                $usulan->update([
                    'pembiayaan_kelurahan' => $validated['pembiayaan_kelurahan'] ?? 0,
                    'pembiayaan_pd' => $validated['pembiayaan_pd'] ?? 0,
                    'pembiayaan_lain' => $validated['pembiayaan_lain'] ?? 0,
                    'uraian_kelompok_sasaran' => $validated['uraian_kelompok_sasaran'] ?? null,
                    'manfaat' => $validated['manfaat'],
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

        // ✅ TAMBAHKAN INI: Kirim Notifikasi ke Warga setelah diputuskan
        try {
            $warga = \App\Models\User::find($usulan->id_warga);
            if ($warga) {
                // Tentukan jenis notifikasi berdasarkan status baru
                $jenisNotif = match($usulan->fresh()->status->value) {
                    \App\Enums\StatusUsulan::KEWENANGAN_KELURAHAN->value => \App\Enums\JenisNotifikasi::USULAN_DIVERIFIKASI,
                    \App\Enums\StatusUsulan::KEWENANGAN_KECAMATAN->value => \App\Enums\JenisNotifikasi::USULAN_DITERUSKAN_KE_KECAMATAN,
                    \App\Enums\StatusUsulan::DITERUSKAN_KE_KECAMATAN->value => \App\Enums\JenisNotifikasi::USULAN_DITERUSKAN_KE_KECAMATAN,
                    \App\Enums\StatusUsulan::DITERUSKAN_KE_SKPD->value => \App\Enums\JenisNotifikasi::USULAN_DITERUSKAN_KE_SKPD,
                    default => \App\Enums\JenisNotifikasi::USULAN_DIVERIFIKASI,
                };

                app(\App\Services\NotifikasiService::class)->kirim(
                    jenis: $jenisNotif,
                    user: $warga,
                    usulan: $usulan->fresh(),
                    data: ['kode_ayo' => $usulan->kode_ayo],
                    url: route('cek-status.detail', $usulan->kode_ayo)
                );
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal kirim notif putuskan: ' . $e->getMessage());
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

        if ($usulan->status === StatusUsulan::DITERUSKAN_KE_SKPD) {
            $penerusan = $usulan->penerusanSkpd()->orderByDesc('urutan')->first();
            if ($penerusan && $penerusan->status_tanggapan !== 'MENUNGGU') {
                return back()->withErrors(['error' => 'SKPD sudah menanggapi usulan ini. Tidak bisa diubah.']);
            }
        }

        try {
            DB::transaction(function () use ($usulan, $user) {
                $statusLama = $usulan->status->value;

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
                    "Ubah keputusan oleh " . label_kelurahan() . " (Human Error)",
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
            return back()->withErrors(['error' => 'Hanya usulan yang ditolak ' . label_kelurahan() . ' yang bisa dibatalkan.']);
        }

        try {
            DB::transaction(function () use ($usulan, $user) {
                $statusLama = $usulan->status;

                Penolakan::where('id_usulan', $usulan->id)->where('level', LevelPenolakan::KELURAHAN->value)->delete();

                $usulan->forceFill([
                    'status' => StatusUsulan::DIVERIFIKASI,
                ])->save();

                RiwayatStatus::create([
                    'id_usulan' => $usulan->id,
                    'status_lama' => $statusLama->value,
                    'status_baru' => StatusUsulan::DIVERIFIKASI->value,
                    'aktor' => $user->id,
                    'waktu' => now(),
                    'catatan' => "Penolakan dibatalkan oleh " . label_kelurahan_lower() . ". Usulan dikembalikan ke antrean.",
                ]);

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

        $validated = $request->validate([
            'id_kampung' => 'nullable|integer|exists:konsep_kampung,id',
            'id_wilayah_kampung' => 'nullable|integer|exists:wilayah,id', // ✅ Validasi baru
            'nama_kampung' => 'required|string|max:150', // Tetap required untuk backup
            'konsep_pembangunan' => 'nullable|string',
            'lokasi_prioritas' => 'nullable|string',
        ]);

        // ✅ Jika id_wilayah_kampung dipilih, pastikan nama_kampung sesuai master data
        if (!empty($validated['id_wilayah_kampung'])) {
            $wilayah = \App\Models\Wilayah::find($validated['id_wilayah_kampung']);
            if ($wilayah) {
                $validated['nama_kampung'] = $wilayah->nama;
            }
        }

        $konsep = KonsepKelurahan::where('id_wilayah', $user->id_wilayah)
            ->where('tahun_siklus', $tahun)
            ->first();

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
                'id_wilayah_kampung' => $validated['id_wilayah_kampung'] ?? null, // ✅ Simpan ID
                'nama_kampung' => $validated['nama_kampung'],
                'konsep_pembangunan' => $validated['konsep_pembangunan'] ?? null,
                'lokasi_prioritas' => $validated['lokasi_prioritas'] ?? null,
            ])->save();

            return back()->with('sukses', label_kampung() . " \"{$kampung->nama_kampung}\" berhasil diperbarui.");
        }

        $urutan = $konsep->kampung()->max('urutan') ?? 0;

        $kampung = KonsepKampung::create([
            'tenant_id' => $user->tenant_id,
            'id_konsep_kelurahan' => $konsep->id,
            'id_wilayah_kampung' => $validated['id_wilayah_kampung'] ?? null, // ✅ Simpan ID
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

        if (! $isPastYear && ! $isFinal) {
            abort(403, 'Form 1 hanya bisa dicetak setelah Konsep disetujui final oleh Bappeda, atau untuk tahun yang sudah lewat.');
        }

        $wilayah = $user->wilayah;
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
            'operator.kelurahan.pdf.form1',
            compact('user', 'konsep', 'wilayah')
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

        $usulanWilayah = $allUsulans->filter(function ($u) {
            return ($u->pembiayaan_kelurahan ?? 0) > 0;
        });

        $usulanPd = $allUsulans->filter(function ($u) {
            return ($u->pembiayaan_pd ?? 0) > 0 || ($u->pembiayaan_lain ?? 0) > 0;
        });

        $wilayah = $user->wilayah;
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('operator.kelurahan.pdf.form2', compact('usulanWilayah', 'usulanPd', 'user', 'wilayah'))
            ->setPaper('a4', 'landscape');
            
        return $pdf->stream('Form-2-' . str_replace(' ', '-', $user->wilayah?->nama) . '.pdf');
    }

    public function cetakForm22()
    {
        $user = auth()->user();
        
        $usulanLuarPagu = Usulan::with(['itemKamus', 'penerusanSkpd.skpd'])
            ->where('id_wilayah', $user->id_wilayah)
            ->where('tahun_siklus', tahun_siklus_aktif())
            ->where('is_luar_pagu', true)
            ->get();

        $usulanLuarKamus = Usulan::with(['penerusanSkpd.skpd'])
            ->where('id_wilayah', $user->id_wilayah)
            ->where('tahun_siklus', tahun_siklus_aktif())
            ->whereNull('id_item_kamus')
            ->where('is_luar_pagu', false)
            ->get();

        $wilayah = $user->wilayah;
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('operator.kelurahan.pdf.form2-2', compact('usulanLuarPagu', 'usulanLuarKamus', 'user', 'wilayah'))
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

        $statusData = $usulans->groupBy('status.value')->map->count();
        
        return view('operator.kelurahan.statistik', compact('stats', 'statusData'));
    }

    public function kembalikanWarga(Request $request, $id)
    {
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
    
            $usulan->update([
                'status' => \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_WARGA,
                'sla_deadline' => null,
            ]);
    
            \App\Models\RiwayatStatus::create([
                'id_usulan' => $usulan->id,
                'status_lama' => $statusLama->value,
                'status_baru' => \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_WARGA->value,
                'aktor' => auth()->id(),
                'waktu' => now(),
                'catatan' => "Dikembalikan ke Warga: " . $request->catatan,
            ]);
    
            \App\Models\Notifikasi::create([
                'id_user' => $usulan->id_warga,
                'id_usulan' => $usulan->id,
                'jenis' => 'USULAN_DIKEMBALIKAN',
                'pesan' => "Usulan {$usulan->kode_ayo} dikembalikan oleh " . label_kelurahan() . ". Alasan: " . $request->catatan,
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
        $isAdmin = $user->role === \App\Enums\Role::ADMIN;

        $query = Usulan::query();
        if (! $isAdmin) {
            // Pastikan scope wilayah kelurahan sesuai dengan yang ada di controller Anda
            $query->where('id_wilayah', $user->id_wilayah); 
        }

        $usulan = $query->findOrFail($id);

        $lokasiWkt = \Illuminate\Support\Facades\DB::table('usulan')
            ->where('id', $usulan->id)
            ->select(\Illuminate\Support\Facades\DB::raw('COALESCE(ST_AsText(lokasi_pekerjaan), ST_AsText(lokasi_pelapor)) as wkt'))
            ->value('wkt');

        // ✅ TAMBAH: URL GeoJSON & Nama Wilayah
        $kodeTenant = strtolower(app()->bound('tenant') ? app('tenant')->kode_tenant : 'yog');
        $urlGeoKelurahan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kelurahan.geojson']);
        $urlGeoKecamatan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kecamatan.geojson']);
        $urlGeoKampung = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kampung.geojson']);

        // Ambil dari data usulan (Opsi B)
        $namaKelurahan = $usulan->wilayah?->nama ?? '';
        $namaKecamatan = $usulan->wilayah?->induk?->nama ?? '';
        $namaKampung = $usulan->kampung?->nama ?? '';

        return view('operator.kelurahan.map-iframe', compact(
            'lokasiWkt', 'urlGeoKelurahan', 'urlGeoKecamatan', 'urlGeoKampung', 'namaKampung', 'namaKelurahan', 'namaKecamatan'
        ));
    }

    public function petaFormIframe()
    {
        return view('operator.kelurahan.map-form-iframe');
    }

    public function simpanInisiatif(Request $request)
    {
        $user = $request->user();
        $tahun = tahun_siklus_aktif();

        $validated = $request->validate([
            'sumber_usulan' => 'required|in:WARGA,KELURAHAN',
            'id_warga' => 'required_if:sumber_usulan,WARGA|nullable|exists:users,id',
            'id_kampung' => 'nullable|required_if:sumber_usulan,WARGA|exists:wilayah,id',
            'nama_dprd' => 'nullable|string|max:150',
            'is_pokir' => 'nullable|boolean',
            'id_dpr' => 'nullable|required_if:is_pokir,true|exists:users,id',
            'is_luar_kamus' => 'nullable|boolean',
            'nama_item_manual' => 'required_if:is_luar_kamus,true|nullable|string|max:255',
            'id_item_kamus' => 'required_if:is_luar_kamus,false|nullable|exists:item_kamus_usulan,id',
            'permasalahan' => 'required|string|min:10',
            'lokasi_pekerjaan_teks' => 'required|string|max:255',
            'lokasi_pelapor' => 'required|string',
            'volume_nilai' => 'required|numeric|min:1',
            'volume_satuan' => 'required|string|max:50',
            'uraian_kelompok_sasaran' => 'required|string|min:5',
            'manfaat' => 'required|string|min:5',
            'sasaran_miskin' => 'nullable|boolean',
            'sasaran_difabel' => 'nullable|boolean',
            'sasaran_anak' => 'nullable|boolean',
            'sasaran_perempuan' => 'nullable|boolean',
            'sasaran_lansia' => 'nullable|boolean',
            'estimasi_harga_warga' => 'nullable|numeric|min:0',
            'estimasi_harga_operator' => 'nullable|numeric|min:0',
            'pembiayaan_kelurahan' => 'nullable|numeric|min:0',
            'pembiayaan_pd' => 'nullable|numeric|min:0',
            'pembiayaan_lain' => 'required_if:is_luar_kamus,true|nullable|numeric|min:0',
            'is_luar_pagu' => 'nullable|boolean',
        ]);

        if ($request->boolean('is_luar_kamus') && ($request->pembiayaan_lain ?? 0) <= 0) {
            return response()->json(['success' => false, 'message' => 'Untuk usulan Luar Kamus, Pembiayaan Lain-lain wajib diisi > 0.'], 422);
        }

        $item = $validated['id_item_kamus'] ? \App\Models\ItemKamusUsulan::find($validated['id_item_kamus']) : null;

        try {
            // ✅ Tambahkan $usulan = 
            $usulan = DB::transaction(function () use ($user, $validated, $tahun, $item, $request) {
                $kodeAyo = 'AYO-' . strtoupper(substr(app('tenant')->kode_tenant ?? 'YOG', 0, 3)) . '-' . $tahun . '-' . strtoupper(substr(uniqid(), -5));
                
                // ✅ Tentukan status di dalam closure agar terbaca
                $statusUsulan = $validated['sumber_usulan'] === 'WARGA' 
                    ? StatusUsulan::USULAN_BARU 
                    : StatusUsulan::DIVERIFIKASI;

                $usulan = Usulan::create([
                    'tenant_id' => $user->tenant_id,
                    'kode_ayo' => $kodeAyo,
                    'tahun_siklus' => $tahun,
                    'id_warga' => $validated['sumber_usulan'] === 'WARGA' ? $validated['id_warga'] : null,
                    'id_wilayah' => $user->id_wilayah,
                    'id_kampung' => $validated['id_kampung'],
                    'sumber_usulan' => $validated['sumber_usulan'],
                    'is_pokir' => $request->boolean('is_pokir'),
                    'id_dpr' => $request->boolean('is_pokir') ? $validated['id_dpr'] : null,
                    'id_item_kamus' => $item?->id,
                    'nama_item_manual' => $request->is_luar_kamus ? $validated['nama_item_manual'] : null,
                    'id_kategori_item' => $item?->id_kategori_item,
                    'permasalahan' => $validated['permasalahan'],
                    'manfaat' => $validated['manfaat'] ?? null,
                    'contact_person' => $request->boolean('is_pokir') ? (\App\Models\User::find($validated['id_dpr'])?->name ?? $user->name) : $user->name,
                    'contact_hp' => $user->no_hp,
                    'lokasi_pekerjaan_teks' => $validated['lokasi_pekerjaan_teks'],
                    'volume_nilai' => $validated['volume_nilai'],
                    'volume_satuan' => $validated['volume_satuan'],
                    'volume_teks' => $validated['volume_nilai'] . ' ' . $validated['volume_satuan'],
                    'uraian_kelompok_sasaran' => $validated['uraian_kelompok_sasaran'],
                    'manfaat' => $validated['manfaat'],
                    'sasaran_miskin' => $validated['sasaran_miskin'] ?? false,
                    'sasaran_difabel' => $validated['sasaran_difabel'] ?? false,
                    'sasaran_anak' => $validated['sasaran_anak'] ?? false,
                    'sasaran_perempuan' => $validated['sasaran_perempuan'] ?? false,
                    'sasaran_lansia' => $validated['sasaran_lansia'] ?? false,
                    // Estimasi disimpan terpisah berdasarkan sumber usulan.
                    'estimasi_harga_warga' => $validated['sumber_usulan'] === 'WARGA'
                    ? ($validated['estimasi_harga_warga'] ?? 0)
                    : null,
                    'estimasi_harga_operator' => $validated['sumber_usulan'] === 'KELURAHAN'
                    ? ($validated['estimasi_harga_operator'] ?? null)
                    : null,
                    'pembiayaan_kelurahan' => $validated['pembiayaan_kelurahan'] ?? 0,
                    'pembiayaan_pd' => $validated['pembiayaan_pd'] ?? 0,
                    'pembiayaan_lain' => $validated['pembiayaan_lain'] ?? 0,
                    'status' => $statusUsulan,
                    'is_luar_pagu' => $request->boolean('is_luar_pagu'),
                ]);

                DB::statement("UPDATE usulan SET lokasi_pekerjaan = ST_GeomFromText(?, 4326) WHERE id = ?", [$validated['lokasi_pelapor'], $usulan->id]);
                
                if ($item) {
                    $usulan->applySnapshotFromKamus($item);
                }

                \App\Models\RiwayatStatus::create([
                    'tenant_id' => $usulan->tenant_id,
                    'id_usulan' => $usulan->id,
                    'status_lama' => null,
                    'status_baru' => $statusUsulan->value,
                    'aktor' => $user->id,
                    'waktu' => now(),
                    'catatan' => 'Usulan baru dibuat oleh Operator ' . label_kelurahan() . ($validated['sumber_usulan'] === 'WARGA' ? ' (Titipan Warga)' : ''),
                ]);

                return $usulan;
            });

            // ✅ NOTIFIKASI KE WARGA (Jika diinput oleh Operator Kelurahan atas nama Warga)
            if ($validated['sumber_usulan'] === 'WARGA' && !empty($validated['id_warga'])) {
                try {
                    $warga = \App\Models\User::find($validated['id_warga']);
                    if ($warga) {
                        app(\App\Services\NotifikasiService::class)->kirim(
                            jenis: \App\Enums\JenisNotifikasi::USULAN_DIVERIFIKASI, // Atau USULAN_BARU sesuaikan Enum Anda
                            user: $warga,
                            usulan: $usulan,
                            data: ['kode_ayo' => $usulan->kode_ayo],
                            url: route('cek-status.detail', $usulan->kode_ayo)
                        );
                    }
                } catch (\Throwable $e) {
                    \Log::warning('Gagal kirim notif ke warga: ' . $e->getMessage());
                }
            }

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
        $validated = $request->validate([
            'usulan_id' => 'required|exists:usulan,id',
            'sumber_usulan' => 'required|in:WARGA,KELURAHAN,KECAMATAN',
            'is_pokir' => 'nullable|boolean',
            'id_dpr' => 'nullable|required_if:is_pokir,true|exists:users,id',
            'permasalahan' => 'required|string',
            'lokasi_pekerjaan_teks' => 'required|string',
            'lokasi_pelapor' => 'required|string', 
            'volume_nilai' => 'required|numeric|min:0',
            'volume_satuan' => 'required|string',
            'uraian_kelompok_sasaran' => 'required|string',
            'manfaat' => 'nullable|string',
            'is_luar_kamus' => 'required|boolean',
            'id_item_kamus' => 'nullable|required_if:is_luar_kamus,0|exists:item_kamus_usulan,id',
            'nama_item_manual' => 'nullable|required_if:is_luar_kamus,1|string|max:255',
            'pembiayaan_kelurahan' => 'nullable|numeric|min:0',
            'pembiayaan_pd' => 'nullable|numeric|min:0',
            'pembiayaan_lain' => 'nullable|numeric|min:0',
            'kewenangan_override' => 'nullable|in:KELURAHAN,KECAMATAN,SKPD,KOTA',
            'id_skpd_override' => 'nullable|required_if:kewenangan_override,SKPD|exists:skpd,id',
            'id_kampung' => 'nullable|exists:wilayah,id',
            'estimasi_harga_warga' => 'nullable|numeric|min:0',
            'estimasi_harga_operator' => 'nullable|numeric|min:0',
        ]);

        $user = auth()->user();
        $query = Usulan::query();
        if ($user->role !== \App\Enums\Role::BAPPEDA && $user->role !== \App\Enums\Role::ADMIN) {
            $query->where('id_wilayah', $user->id_wilayah);
        }
        $usulan = $query->findOrFail($request->usulan_id);

        if (in_array($usulan->status->value, ['SELESAI', 'MASUK_REKAP_KOTA', 'DIARSIPKAN'])) {
            return response()->json(['message' => 'Usulan yang sudah final tidak dapat diedit.'], 403);
        }

        $pembiayaan_kelurahan = $request->is_luar_kamus ? 0 : ($request->pembiayaan_kelurahan ?? 0);
        $pembiayaan_pd = $request->is_luar_kamus ? 0 : ($request->pembiayaan_pd ?? 0);
        $pembiayaan_lain = $request->pembiayaan_lain ?? 0;

        $updateData = [
            'sumber_usulan' => $request->sumber_usulan,
            'permasalahan' => $request->permasalahan,
            'lokasi_pekerjaan_teks' => $request->lokasi_pekerjaan_teks,
            'volume_nilai' => $request->volume_nilai,
            'volume_satuan' => $request->volume_satuan,
            'uraian_kelompok_sasaran' => $request->uraian_kelompok_sasaran,
            'manfaat' => $request->manfaat,
            'sasaran_miskin' => $request->sasaran_miskin ? 1 : 0,
            'sasaran_difabel' => $request->sasaran_difabel ? 1 : 0,
            'sasaran_anak' => $request->sasaran_anak ? 1 : 0,
            'sasaran_perempuan' => $request->sasaran_perempuan ? 1 : 0,
            'sasaran_lansia' => $request->sasaran_lansia ? 1 : 0,
            'pembiayaan_kelurahan' => $validated['pembiayaan_kelurahan'] ?? 0,
            'pembiayaan_pd' => $validated['pembiayaan_pd'] ?? 0,
            'pembiayaan_lain' => $validated['pembiayaan_lain'] ?? 0,
            // Estimasi warga dan operator merupakan data terpisah.
            // Tidak boleh berubah akibat perubahan sumber atau pembiayaan.
            'estimasi_harga_warga' => $usulan->estimasi_harga_warga,
            'estimasi_harga_operator' => $validated['sumber_usulan'] === 'KELURAHAN'
            ? ($validated['estimasi_harga_operator'] ?? $usulan->estimasi_harga_operator)
            : $usulan->estimasi_harga_operator,
            'is_luar_pagu' => $request->is_luar_pagu ? 1 : 0,
            'id_item_kamus' => $request->is_luar_kamus ? null : $request->id_item_kamus,
            'nama_item_manual' => $request->is_luar_kamus ? $request->nama_item_manual : null,
            'is_pokir' => $request->boolean('is_pokir'),
            'id_dpr' => $request->boolean('is_pokir') ? $validated['id_dpr'] : null,
            'contact_person' => $request->boolean('is_pokir') ? (\App\Models\User::find($validated['id_dpr'])?->name ?? $user->name) : $user->name,
            'id_kampung' => $validated['id_kampung'] ?? null,
        ];

        // 5. Eksekusi Update Data Teks
        $usulan->update($updateData);

        // 6. Paksa Update Koordinat via Raw Statement (Agar PostGIS pasti tersimpan)
        if (!empty($request->lokasi_pelapor) && str_contains($request->lokasi_pelapor, 'POINT')) {
            \DB::statement("UPDATE usulan SET lokasi_pekerjaan = ST_GeomFromText(?, 4326) WHERE id = ?", [
                $request->lokasi_pelapor, 
                $usulan->id
            ]);
        }

        if (!$request->is_luar_kamus) {
            $itemKamus = \App\Models\ItemKamusUsulan::find($request->id_item_kamus);
            if ($itemKamus) {
                $usulan->applySnapshotFromKamus($itemKamus);
            }
        } else {
            $usulan->update([
                'nama_item_snapshot' => $request->nama_item_manual,
                'harga_satuan_min_snapshot' => null,
                'harga_satuan_max_snapshot' => null,
                'satuan_snapshot' => $request->volume_satuan,
                'kode_item_snapshot' => null,
            ]);
        }

        // 8. Catat Riwayat Status (Audit Log)
        \App\Models\RiwayatStatus::create([
            'id_usulan' => $usulan->id,
            'status_lama' => $usulan->status->value,
            'status_baru' => $usulan->status->value,
            'aktor' => auth()->id(), // ✅ Perbaikan: Gunakan ID User, bukan Nama
            'waktu' => now(),
            'catatan' => 'Operator (' . auth()->user()->name . ') memperbarui detail data usulan melalui form Wizard.',
        ]);

        if ($request->filled('kewenangan_override')) {
            // 1. Ubah string menjadi Enum
            $kewenanganEnum = \App\Enums\Kewenangan::from($request->kewenangan_override);
            
            // 2. Cari objek SKPD (jika ada)
            $skpdObj = $request->id_skpd_override ? \App\Models\Skpd::find($request->id_skpd_override) : null;
            
            // 3. Panggil fungsi dengan parameter yang benar
            app(\App\Services\KewenanganService::class)->putuskanManual(
                $usulan,
                $kewenanganEnum,  // Parameter ke-2 (Enum)
                auth()->user(),   // Parameter ke-3 (User)
                $skpdObj,         // Parameter ke-4 (Skpd)
                'Diubah via form Edit Wizard oleh Operator.' // Parameter ke-5 (Alasan)
            );
        }

        // ✅ TAMBAHKAN INI: Kirim Notifikasi ke Warga setelah diputuskan
        try {
            $warga = \App\Models\User::find($usulan->id_warga);
            if ($warga) {
                // Tentukan jenis notifikasi berdasarkan status baru
                $jenisNotif = match($usulan->fresh()->status->value) {
                    \App\Enums\StatusUsulan::KEWENANGAN_KELURAHAN->value => \App\Enums\JenisNotifikasi::USULAN_DIVERIFIKASI,
                    \App\Enums\StatusUsulan::KEWENANGAN_KECAMATAN->value => \App\Enums\JenisNotifikasi::USULAN_DITERUSKAN_KE_KECAMATAN,
                    \App\Enums\StatusUsulan::DITERUSKAN_KE_KECAMATAN->value => \App\Enums\JenisNotifikasi::USULAN_DITERUSKAN_KE_KECAMATAN,
                    \App\Enums\StatusUsulan::DITERUSKAN_KE_SKPD->value => \App\Enums\JenisNotifikasi::USULAN_DITERUSKAN_KE_SKPD,
                    default => \App\Enums\JenisNotifikasi::USULAN_DIVERIFIKASI,
                };

                app(\App\Services\NotifikasiService::class)->kirim(
                    jenis: $jenisNotif,
                    user: $warga,
                    usulan: $usulan->fresh(),
                    data: ['kode_ayo' => $usulan->kode_ayo],
                    url: route('cek-status.detail', $usulan->kode_ayo)
                );
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal kirim notif putuskan: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Usulan berhasil diperbarui.',
            'redirect_url' => route('operator.kelurahan.detail', $usulan->id) // ✅ Redirect ke halaman detail
        ]);
    }

    public function hapusInisiatif(Request $request, int $id)
    {
        $user = $request->user();
        $usulan = Usulan::where('id_wilayah', $user->id_wilayah)
            ->whereNull('id_warga')
            ->where('sumber_usulan', 'KELURAHAN')
            ->findOrFail($id);

        if ($usulan->status->value === 'SELESAI' || $usulan->status->value === 'MASUK_REKAP_KOTA') {
            return back()->withErrors(['hapus' => 'Usulan yang sudah final tidak dapat dihapus.']);
        }

        try {
            DB::transaction(function () use ($usulan, $user) {
                // Hapus data relasi terlebih dahulu (jika tidak ada onDelete Cascade di DB)
                \App\Models\UsulanKeputusanKewenangan::where('id_usulan', $usulan->id)->delete();
                \App\Models\PenerusanSkpd::where('id_usulan', $usulan->id)->delete();
                \App\Models\RiwayatStatus::where('id_usulan', $usulan->id)->delete();
                
                $usulan->delete();
            });

            return redirect()->route('operator.kelurahan.semua')
                ->with('sukses', 'Usulan inisiatif berhasil dihapus.');
        } catch (\Throwable $e) {
            \Log::error('Gagal hapus usulan: ' . $e->getMessage());
            return back()->withErrors(['hapus' => 'Gagal menghapus usulan: ' . $e->getMessage()]);
        }
    }

    public function cariWarga(Request $request)
    {
        $user = $request->user();
        $search = $request->query('q');

        if (strlen($search) < 3) {
            return response()->json([]);
        }

        $wargas = \App\Models\User::where('role', \App\Enums\Role::WARGA)
            ->where('id_wilayah', $user->id_wilayah)
            ->where(function($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                  ->orWhere('nik', 'ilike', "%{$search}%");
            })
            ->limit(20)
            ->get(['id', 'name', 'nik', 'id_kampung']);

        return response()->json($wargas);
    }
}