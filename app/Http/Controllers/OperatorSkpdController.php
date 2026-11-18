<?php

namespace App\Http\Controllers;

use App\Enums\StatusTanggapan;
use App\Enums\StatusUsulan;
use App\Models\BuktiDukung;
use App\Services\BuktiDukungService;
use App\Models\PenerusanSkpd;
use App\Services\PenerusanService;
use App\Models\PengajuanPerpanjangan;
use App\Models\Usulan;
use App\Enums\AlasanPengembalian;
use App\Enums\AlasanPenolakan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperatorSkpdController extends Controller
{
    public function __construct(
        private PenerusanService $penerusanSvc,
        private BuktiDukungService $buktiSvc,
    ) {}
    
    /**
     * Antrean: penerusan yang berstatus MENUNGGU untuk SKPD user.
     */
    public function antrean(Request $request)
    {
        $user = $request->user();
        $isAdmin = $user->role === \App\Enums\Role::ADMIN;

        if (! $isAdmin && ! $user->id_skpd) {
            abort(403, 'Akun Anda belum terhubung ke SKPD. Hubungi administrator.');
        }

        $query = PenerusanSkpd::with(['usulan', 'skpd'])
            ->whereIn('status_tanggapan', [
                StatusTanggapan::MENUNGGU->value,
                StatusTanggapan::LEWAT_SLA->value,
            ]);

        if (! $isAdmin) {
            $query->where('id_skpd', $user->id_skpd);
        }

        $tab = $request->query('tab', 'semua');
        if ($tab === 'menunggu') {
            $query->where('status_tanggapan', StatusTanggapan::MENUNGGU->value);
        } elseif ($tab === 'lewat_sla') {
            $query->where('status_tanggapan', StatusTanggapan::LEWAT_SLA->value);
        }

        $penerusan = $query->orderBy('sla_deadline')->paginate(20);

        $statsQuery = PenerusanSkpd::query();
        if (! $isAdmin) {
            $statsQuery->where('id_skpd', $user->id_skpd);
        }

        $stats = [
            'menunggu' => (clone $statsQuery)->where('status_tanggapan', StatusTanggapan::MENUNGGU->value)->count(),
            'hampir_sla' => (clone $statsQuery)->where('status_tanggapan', StatusTanggapan::MENUNGGU->value)
                ->whereNotNull('sla_deadline')
                ->whereBetween('sla_deadline', [now(), now()->addDays(2)])
                ->count(),
            'lewat_sla' => (clone $statsQuery)->where('status_tanggapan', StatusTanggapan::LEWAT_SLA->value)->count(),
            'ditindaklanjuti' => (clone $statsQuery)->where('status_tanggapan', StatusTanggapan::DITINDAKLANJUTI->value)->count(),
        ];

        return view('operator.skpd.antrean', compact('penerusan', 'stats', 'tab'));
    }

    /**
     * Semua penerusan (riwayat) untuk SKPD.
     */
    public function semua(Request $request)
    {
        $user = $request->user();
        $isAdmin = $user->role === \App\Enums\Role::ADMIN;
        $search = $request->query('q');
        $status = $request->query('status');

        $query = \App\Models\PenerusanSkpd::with(['usulan.wilayah', 'usulan.itemKamus', 'usulan.warga'])
            ->orderByDesc('tanggal_terus');

        if (! $isAdmin) {
            $query->where('id_skpd', $user->id_skpd);
        }

        if ($search) {
            $query->whereHas('usulan', function($q) use ($search) {
                $q->where('kode_ayo', 'ilike', "%{$search}%")
                  ->orWhere('permasalahan', 'ilike', "%{$search}%");
            });
        }

        if ($status) {
            $query->where('status_tanggapan', $status);
        }

        $penerusan = $query->paginate(20)->withQueryString();

        $statsQuery = \App\Models\PenerusanSkpd::query();
        if (! $isAdmin) {
            $statsQuery->where('id_skpd', $user->id_skpd);
        }

        $stats = [
            'total' => (clone $statsQuery)->count(),
            'menunggu' => (clone $statsQuery)->where('status_tanggapan', 'MENUNGGU')->count(),
        ];

        return view('operator.skpd.semua', compact('penerusan', 'stats', 'search', 'status'));
    }

    public function statistik()
    {
        $user = auth()->user();
        $penerusan = \App\Models\PenerusanSkpd::with('usulan')->where('id_skpd', $user->id_skpd)->get();

        $stats = [
            'total' => $penerusan->count(),
            'anggaran' => $penerusan->sum(function($p) {
                return ($p->usulan->pembiayaan_kelurahan ?? 0) + ($p->usulan->pembiayaan_pd ?? 0) + ($p->usulan->pembiayaan_lain ?? 0);
            }),
        ];

        $statusData = $penerusan->groupBy('status_tanggapan.value')->map->count();

        return view('operator.skpd.statistik', compact('stats', 'statusData'));
    }

    /**
     * Detail penerusan + aksi.
     */
    public function detail(Request $request, int $id)
    {
        $user = $request->user();
        $isAdmin = $user->role === \App\Enums\Role::ADMIN;

        $query = PenerusanSkpd::with([
            'usulan.wilayah.induk',
            'usulan.itemKamus.kategori',
            'usulan.riwayatStatus',
            'usulan.keputusanKewenangan.kriteria',
            'skpd',
            'skpdSaran',
            'buktiDukung.uploader',
            'pengajuanPerpanjangan',
        ]);

        if (! $isAdmin) {
            $query->where('id_skpd', $user->id_skpd);
        }

        $penerusan = $query->findOrFail($id);

        $usulan = $penerusan->usulan;
        $sisaWaktu = app(\App\Services\SlaService::class)->sisaWaktu($penerusan->sla_deadline);

        $perpanjanganPending = $penerusan->pengajuanPerpanjangan()
            ->whereNull('disetujui')
            ->first();

        $canProcess = ! $isAdmin && in_array($penerusan->status_tanggapan->value, [
            StatusTanggapan::MENUNGGU->value,
            StatusTanggapan::LEWAT_SLA->value,
        ]);

        $allSkpd = \App\Models\Skpd::where('id', '!=', $user->id_skpd)
            ->where('aktif', true)
            ->orderBy('nama')
            ->get();

        return view('operator.skpd.detail', compact(
            'penerusan',
            'usulan',
            'sisaWaktu',
            'perpanjanganPending',
            'canProcess',
            'allSkpd'
        ));
    }

    public function unggahBuktiPerbaikan(Request $request, int $id)
    {
        $request->validate([
            'file_bukti' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'], // Maks 5MB
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $penerusan = PenerusanSkpd::where('id_skpd', $request->user()->id_skpd)->findOrFail($id);
        $usulan = $penerusan->usulan;

        if ($usulan->status !== \App\Enums\StatusUsulan::BUKTI_PERLU_PERBAIKAN) {
            return back()->with('error', 'Usulan ini tidak dalam status membutuhkan perbaikan bukti.');
        }

        try {
            // Simpan file fisik ke storage
            $path = $request->file('file_bukti')->store('bukti-dukung', 'public');

            // Panggil Service
            app(\App\Services\BuktiDukungService::class)->unggah(
                $penerusan,
                'PERBAIKAN', // jenis file
                $path,       // path dari file yang baru diupload
                $request->keterangan ?? 'Perbaikan bukti dukung oleh SKPD',
                $request->user()
            );

            // Ubah status usulan menjadi DITINDAKLANJUTI kembali agar bisa diverifikasi ulang Bappeda
            $usulan->update(['status' => \App\Enums\StatusUsulan::DITINDAKLANJUTI]);

            return redirect()->route('operator.skpd.detail', $id)
                ->with('sukses', 'Bukti dukung perbaikan berhasil diunggah. Menunggu verifikasi Bappeda.');

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal unggah bukti perbaikan: ' . $e->getMessage());
            return back()->with('error', 'Gagal mengunggah: ' . $e->getMessage());
        }
    }

    /**
     * Tanggapi dengan tindak lanjut + bukti dukung.
     */
    public function tanggapiTindakLanjut(Request $request, int $id)
    {
        $user = $request->user();
        $penerusan = PenerusanSkpd::where('id_skpd', $user->id_skpd)->findOrFail($id);

        $validated = $request->validate([
            'uraian_tanggapan' => 'required|string|min:10|max:2000',
            'bukti_path' => 'required|string|max:255',
            'bukti_keterangan' => 'nullable|string|max:500',
        ], [
            'uraian_tanggapan.required' => 'Uraian tanggapan wajib diisi.',
            'uraian_tanggapan.min' => 'Uraian minimal 10 karakter.',
            'bukti_path.required' => 'Path bukti dukung wajib diisi (minimal placeholder).',
        ]);

        try {
            DB::transaction(function () use ($penerusan, $validated, $user) {
                // 1. Tanggapi dulu (mengubah status → DITINDAKLANJUTI)
                $this->penerusanSvc->tanggapiTindakLanjut(
                    $penerusan,
                    $validated['uraian_tanggapan'],
                    $user,
                );

                // 2. Unggah bukti (status sudah DITINDAKLANJUTI, validasi service pass)
                $penerusan->refresh();
                $this->buktiSvc->unggah(
                    $penerusan,
                    'foto',
                    $validated['bukti_path'],
                    $validated['bukti_keterangan'] ?? null,
                    $user,
                );
            });
        } catch (\Throwable $e) {
            \Log::error('Gagal tanggapi tindak lanjut', ['id' => $id, 'error' => $e->getMessage()]);
            return back()->withErrors(['tanggapi' => 'Gagal memproses: ' . $e->getMessage()])->withInput();
        }

        return redirect()->route('operator.skpd.detail', $id)
            ->with('sukses', 'Tanggapan dan bukti dukung berhasil dikirim ke Bappeda untuk verifikasi.');
    }

    /**
     * Tanggapi tanpa tindak lanjut.
     */
    public function tanggapiTanpaTindak(Request $request, int $id)
    {
        $user = $request->user();
        $penerusan = PenerusanSkpd::where('id_skpd', $user->id_skpd)->findOrFail($id);

        $validated = $request->validate([
            'uraian_tanggapan' => 'required|string|min:10|max:2000',
        ]);

        try {
            $this->penerusanSvc->tanggapiTanpaTindak(
                $penerusan,
                $validated['uraian_tanggapan'],
                $user,
            );
        } catch (\Throwable $e) {
            return back()->withErrors(['tanggapi' => 'Gagal: ' . $e->getMessage()])->withInput();
        }

        return redirect()->route('operator.skpd.detail', $id)
            ->with('sukses', 'Tanggapan terkirim. Usulan akan masuk Rekap ' . label_wilayah_induk() . ' (belum ditindaklanjuti).');
    }

    /**
     * Tolak usulan.
     */
    public function tolak(Request $request, int $id)
    {
        $user = $request->user();
        $penerusan = PenerusanSkpd::where('id_skpd', $user->id_skpd)->findOrFail($id);

        $validated = $request->validate([
            'alasan_penolakan' => 'required|in:BUKAN_KEWENANGAN,DI_LUAR_WILAYAH,SUDAH_ADA_PROGRAM,DATA_TIDAK_LENGKAP,LAINNYA',
            'catatan_penolakan' => 'required|string|min:10|max:1000',
            'id_skpd_saran' => 'nullable|exists:skpd,id',
        ]);

        // Validasi: BUKAN_KEWENANGAN wajib saran SKPD
        if ($validated['alasan_penolakan'] === 'BUKAN_KEWENANGAN' && empty($validated['id_skpd_saran'])) {
            return back()->withErrors(['id_skpd_saran' => 'Alasan "Bukan Kewenangan" wajib menyarankan SKPD pengganti.'])->withInput();
        }

        try {
            $skpdSaran = ! empty($validated['id_skpd_saran'])
                ? \App\Models\Skpd::find($validated['id_skpd_saran'])
                : null;

            $this->penerusanSvc->tolak(
                $penerusan,
                AlasanPenolakan::from($validated['alasan_penolakan']),
                $validated['catatan_penolakan'],
                $user,
                $skpdSaran,
            );
        } catch (\Throwable $e) {
            return back()->withErrors(['tolak' => 'Gagal: ' . $e->getMessage()])->withInput();
        }

        return redirect()->route('operator.skpd.antrean')
            ->with('sukses', 'Usulan ditolak. Bappeda akan memverifikasi penolakan.');
    }

    /**
     * Kembalikan ke kecamatan.
     */
    public function kembalikan(Request $request, int $id)
    {
        $user = $request->user();
        $penerusan = PenerusanSkpd::where('id_skpd', $user->id_skpd)->findOrFail($id);

        $validated = $request->validate([
            'alasan_pengembalian' => 'required|in:SALAH_KIRIM_SKPD,KATEGORI_TIDAK_SESUAI,BUKAN_KEWENANGAN_SKPD,LAINNYA',
            'catatan_pengembalian' => 'required|string|min:10|max:1000',
        ]);

        try {
            $this->penerusanSvc->kembalikan(
                $penerusan,
                AlasanPengembalian::from($validated['alasan_pengembalian']),
                $validated['catatan_pengembalian'],
                $user,
            );
        } catch (\Throwable $e) {
            return back()->withErrors(['kembalikan' => 'Gagal: ' . $e->getMessage()])->withInput();
        }

        return redirect()->route('operator.skpd.antrean')
            ->with('sukses', 'Usulan dikembalikan ke ' . label_wilayah_lower() . ' untuk diteruskan ke SKPD yang tepat.');
    }

    /**
     * Ajukan perpanjangan SLA.
     */
    public function ajukanPerpanjangan(Request $request, int $id)
    {
        $user = $request->user();
        $penerusan = PenerusanSkpd::where('id_skpd', $user->id_skpd)->findOrFail($id);

        $validated = $request->validate([
            'alasan_perpanjangan' => 'required|string|min:10|max:1000',
        ]);

        try {
            $this->penerusanSvc->ajukanPerpanjangan(
                $penerusan,
                $validated['alasan_perpanjangan'],
                $user,
            );
        } catch (\Throwable $e) {
            return back()->withErrors(['perpanjangan' => 'Gagal: ' . $e->getMessage()])->withInput();
        }

        return redirect()->route('operator.skpd.detail', $id)
            ->with('sukses', 'Pengajuan perpanjangan SLA terkirim ke Bappeda. Menunggu persetujuan.');
    }

    public function petaUsulanIframe($id)
    {
        $user = auth()->user();
        $isAdmin = $user->role === \App\Enums\Role::ADMIN;

        $query = \App\Models\PenerusanSkpd::query();
        if (! $isAdmin) {
            $query->where('id_skpd', $user->id_skpd);
        }

        $penerusan = $query->findOrFail($id);
        $usulan = $penerusan->usulan; // Untuk mengambil data wilayah & kampung

        $lokasiWkt = \Illuminate\Support\Facades\DB::table('usulan')
            ->where('id', $penerusan->id_usulan)
            ->select(\Illuminate\Support\Facades\DB::raw('COALESCE(ST_AsText(lokasi_pekerjaan), ST_AsText(lokasi_pelapor)) as wkt'))
            ->value('wkt');

        $kodeTenant = strtolower(app()->bound('tenant') ? app('tenant')->kode_tenant : 'yog');
        $urlGeoKelurahan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kelurahan.geojson']);
        $urlGeoKecamatan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kecamatan.geojson']);
        $urlGeoKampung   = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kampung.geojson']);

        $namaKampung   = $usulan->kampung?->nama ?? '';
        $namaKelurahan = $usulan->wilayah?->nama ?? '';
        $namaKecamatan = $usulan->wilayah?->induk?->nama ?? '';

        return view('operator.skpd.map-iframe', compact(
            'lokasiWkt', 'urlGeoKelurahan', 'urlGeoKecamatan', 'urlGeoKampung',
            'namaKelurahan', 'namaKecamatan', 'namaKampung'
        ));
    }
}