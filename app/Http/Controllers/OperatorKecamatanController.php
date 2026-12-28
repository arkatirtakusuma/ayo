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

    // ✅ FUNGSI BARU: Menggabungkan ID Kecamatan + ID Kelurahan di bawahnya
    private function idWilayahDiKecamatan($user): array
    {
        if (! $user->id_wilayah) {
            return [];
        }

        $idKelurahan = Wilayah::where('level', 'KELURAHAN')
            ->where('id_induk', $user->id_wilayah)
            ->pluck('id')
            ->toArray();

        return array_merge([$user->id_wilayah], $idKelurahan);
    }

    public function antrean(Request $request)
    {
        $user = $request->user();
        $isAdmin = $user->role === \App\Enums\Role::ADMIN;
        $idWilayahScope = $isAdmin ? [] : $this->idWilayahDiKecamatan($user);

        if (! $isAdmin && empty($idWilayahScope)) {
            abort(403, 'Anda tidak memiliki wilayah ' . label_wilayah_lower() . ' yang valid.');
        }

        $tab = $request->query('tab', 'semua');

        $baseQuery = Usulan::query();
        if (! $isAdmin) {
            $baseQuery->whereIn('id_wilayah', $idWilayahScope);
        }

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

            'dari_skpd' => (clone $baseQuery)->where('status', StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value)->count(),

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

        $query = Usulan::with(['warga', 'itemKamus', 'wilayah']);
        if (! $isAdmin) {
            $query->whereIn('id_wilayah', $idWilayahScope);
        }

        if ($tab === 'baru') {
            $query->whereIn('status', [
                StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
                StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value
            ]);
        } elseif ($tab === 'dari_skpd') {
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
        $isAdmin = $user->role === \App\Enums\Role::ADMIN;
        $idWilayahScope = $isAdmin ? [] : $this->idWilayahDiKecamatan($user);

        $search = $request->query('q');
        $status = $request->query('status');

        $query = Usulan::with(['warga', 'itemKamus', 'wilayah'])
            ->orderByDesc('created_at');

        if (! $isAdmin) {
            $query->whereIn('id_wilayah', $idWilayahScope);
        }

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('kode_ayo', 'ilike', "%{$search}%")
                  ->orWhere('permasalahan', 'ilike', "%{$search}%");
            });
        }

        if ($status) {
            $query->where('status', $status);
        }

        $kelurahanFilter = $request->query('kelurahan');
        if ($kelurahanFilter) {
            $query->where('id_wilayah', $kelurahanFilter);
        }

        $usulan = $query->paginate(20)->withQueryString();

        $statsQuery = Usulan::query();
        if (! $isAdmin) {
            $statsQuery->whereIn('id_wilayah', $idWilayahScope);
        }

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
            'anggaran' => (clone $statsQuery)->sum(\Illuminate\Support\Facades\DB::raw('COALESCE(pembiayaan_kelurahan, 0) + COALESCE(pembiayaan_pd, 0) + COALESCE(pembiayaan_lain, 0)')),
        ];

        $allItems = \App\Models\ItemKamusUsulan::with('kategori')
            ->where('tahun_kamus', tahun_siklus_aktif())
            ->where('aktif', true)
            ->orderBy('kode')
            ->get();

        $allSkpd = \App\Models\Skpd::orderBy('nama')->get();

        $availableKelurahans = $isAdmin
            ? \App\Models\Wilayah::where('level', 'KELURAHAN')->orderBy('nama')->get()
            : \App\Models\Wilayah::whereIn('id', $this->idKelurahanDiKecamatan($user))->orderBy('nama')->get();

        $kodeTenant = strtolower(app()->bound('tenant') ? app('tenant')->kode_tenant : 'yog');
        $urlGeoKelurahan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kelurahan.geojson']);
        $urlGeoKecamatan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kecamatan.geojson']);
        $urlGeoKampung = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kampung.geojson']);

        $dprList = \App\Models\User::where('role', \App\Enums\Role::DPR)->orderBy('name')->get();

        // ✅ Ambil semua kampung di kecamatan ini (dengan relasi induk/kelurahan untuk optgroup)
        $idKelurahan = $this->idKelurahanDiKecamatan($user);
        $kampungList = \App\Models\Wilayah::with('induk')
            ->where('level', 'KAMPUNG')
            ->whereIn('id_induk', $idKelurahan)
            ->orderBy('nama')->get();

        return view('operator.kecamatan.semua', compact('usulan', 'stats', 'search', 'status', 'allItems', 'allSkpd', 'urlGeoKampung', 'urlGeoKelurahan', 'urlGeoKecamatan', 'availableKelurahans', 'kelurahanFilter', 'dprList', 'kampungList'));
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
            'sumber_usulan' => 'required|in:WARGA,KECAMATAN',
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

        // ✅ Tentukan ID Wilayah (Kelurahan) secara otomatis
        $idWilayahUsulan = $user->id_wilayah; // Default fallback
        if ($validated['sumber_usulan'] === 'WARGA' && !empty($validated['id_warga'])) {
            $warga = \App\Models\User::find($validated['id_warga']);
            $idWilayahUsulan = $warga ? $warga->id_wilayah : $user->id_wilayah;
        } elseif (!empty($validated['id_kampung'])) {
            $kampung = \App\Models\Wilayah::find($validated['id_kampung']);
            if ($kampung) $idWilayahUsulan = $kampung->id_induk;
        }

        try {
            // ✅ Simpan ke variabel $usulan agar bisa dipakai untuk notifikasi
            $usulan = DB::transaction(function () use ($user, $validated, $tahun, $item, $request, $idWilayahUsulan) {
                $kodeAyo = 'AYO-' . strtoupper(substr(app('tenant')->kode_tenant ?? 'YOG', 0, 3)) . '-' . $tahun . '-' . strtoupper(substr(uniqid(), -5));
                
                $statusUsulan = $validated['sumber_usulan'] === 'WARGA' 
                    ? StatusUsulan::USULAN_BARU 
                    : StatusUsulan::DIVERIFIKASI;

                $usulan = Usulan::create([
                    'tenant_id' => $user->tenant_id,
                    'kode_ayo' => $kodeAyo,
                    'tahun_siklus' => $tahun,
                    'id_warga' => $validated['sumber_usulan'] === 'WARGA' ? $validated['id_warga'] : null,
                    'id_wilayah' => $idWilayahUsulan, // ✅ Dinamis
                    'id_kampung' => $validated['id_kampung'],
                    'sumber_usulan' => $validated['sumber_usulan'],
                    'is_pokir' => $request->boolean('is_pokir'),
                    'id_dpr' => $request->boolean('is_pokir') ? $validated['id_dpr'] : null,
                    'id_item_kamus' => $item?->id,
                    'nama_item_manual' => $request->is_luar_kamus ? $validated['nama_item_manual'] : null,
                    'id_kategori_item' => $item?->id_kategori_item,
                    'permasalahan' => $validated['permasalahan'],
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
                    'estimasi_harga_operator' => $validated['sumber_usulan'] === 'KECAMATAN'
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
                    'catatan' => 'Usulan baru dibuat oleh Operator ' . label_wilayah() . ($validated['sumber_usulan'] === 'WARGA' ? ' (Titipan Warga)' : ''),
                ]);

                return $usulan;
            });

            // ✅ 1. NOTIFIKASI KE WARGA (Hanya jika sumbernya Warga)
            if ($validated['sumber_usulan'] === 'WARGA' && !empty($validated['id_warga'])) {
                try {
                    $warga = \App\Models\User::find($validated['id_warga']);
                    if ($warga) {
                        app(\App\Services\NotifikasiService::class)->kirim(
                            jenis: \App\Enums\JenisNotifikasi::USULAN_DIVERIFIKASI,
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

            // ✅ 2. NOTIFIKASI KE KELURAHAN (SELALU KIRIM, baik dari Warga maupun Kecamatan)
            try {
                $operatorKelurahan = \App\Models\User::where('role', 'OP_KELURAHAN')
                    ->where('id_wilayah', $idWilayahUsulan) // Wilayah kelurahan dari kampung/warga
                    ->where('aktif', true)
                    ->get();

                // Tentukan teks sumber untuk pesan notifikasi
                $sumberTeks = $validated['sumber_usulan'] === 'WARGA' ? 'titipan Warga' : 'Inisiatif Kecamatan';

                foreach ($operatorKelurahan as $op) {
                    \App\Models\Notifikasi::create([
                        'id_user' => $op->id,
                        'id_usulan' => $usulan->id,
                        'jenis' => 'USULAN_BARU_DARI_KECAMATAN',
                        'pesan' => "Usulan baru ({$sumberTeks}) dari Kecamatan telah ditambahkan ke wilayah Anda.\n\nUsulan {$usulan->kode_ayo}: {$usulan->permasalahan}",
                        'url' => route('operator.kelurahan.detail', $usulan->id),
                        'kanal' => 'IN_APP',
                        'terkirim_pada' => now(),
                    ]);
                }
            } catch (\Throwable $e) {
                \Log::warning('Gagal kirim notif ke kelurahan: ' . $e->getMessage());
            }

            return response()->json([
                'success' => true, 
                'redirect_url' => route('operator.kecamatan.semua'),
                'message' => 'Usulan berhasil disimpan.'
            ]);
        } catch (\Throwable $e) {
            \Log::error('Gagal simpan inisiatif kecamatan: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function updateInisiatif(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'usulan_id' => 'required|exists:usulan,id',
            'sumber_usulan' => 'required|in:WARGA,KELURAHAN,KECAMATAN',
            'is_pokir' => 'nullable|boolean',
            'id_dpr' => 'nullable|required_if:is_pokir,true|exists:users,id',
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
            'manfaat' => 'nullable|string|min:5',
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
            'id_kampung' => 'nullable|exists:wilayah,id',
            'estimasi_harga_warga' => 'nullable|numeric|min:0',
            'estimasi_harga_operator' => 'nullable|numeric|min:0',
        ]);

        $user = auth()->user();
        $query = Usulan::query();
        if ($user->role !== \App\Enums\Role::BAPPEDA && $user->role !== \App\Enums\Role::ADMIN) {
            $query->whereIn('id_wilayah', $this->idWilayahDiKecamatan($user));
        }
        $usulan = $query->findOrFail($validated['usulan_id']);

        // ✅ VALIDASI MANUAL: Cek apakah kampung yang dipilih milik kelurahan usulan ini
        if (!empty($validated['id_kampung'])) {
            $isValidKampung = \App\Models\Wilayah::where('id', $validated['id_kampung'])
                ->where('level', 'KAMPUNG')
                ->where('id_induk', $usulan->id_wilayah) // Kunci ke kelurahan asal usulan
                ->exists();

            if (!$isValidKampung) {
                return response()->json([
                    'success' => false, 
                    'message' => 'Kampung yang dipilih tidak sesuai dengan kelurahan asal usulan ini.'
                ], 422);
            }
        }
        
        // Cek apakah usulan masih boleh diedit (SKPD belum menanggapi)
        if ($usulan->status === StatusUsulan::DITERUSKAN_KE_SKPD) {
            $penerusan = $usulan->penerusanSkpd()->orderByDesc('urutan')->first();
            if ($penerusan && $penerusan->status_tanggapan !== 'MENUNGGU') {
                return response()->json(['success' => false, 'message' => 'SKPD sudah menanggapi usulan ini. Tidak bisa diedit.'], 403);
            }
        }

        $item = $validated['id_item_kamus'] ? \App\Models\ItemKamusUsulan::find($validated['id_item_kamus']) : null;

        try {
            DB::transaction(function () use ($usulan, $validated, $user, $item, $request) {
                // ✅ HANYA UPDATE DATA INPUTAN. TIDAK MENYENTUH STATUS ATAU KEPUTUSAN KEWENANGAN.
                $usulan->update([
                    'sumber_usulan' => $validated['sumber_usulan'],
                    'id_item_kamus' => $item?->id,
                    'nama_item_manual' => $request->is_luar_kamus ? $validated['nama_item_manual'] : null,
                    'id_kategori_item' => $item?->id_kategori_item,
                    'permasalahan' => $validated['permasalahan'],
                    'is_pokir' => $request->boolean('is_pokir'),
                    'id_dpr' => $request->boolean('is_pokir') ? $validated['id_dpr'] : null,
                    'contact_person' => $request->boolean('is_pokir') ? (\App\Models\User::find($validated['id_dpr'])?->name ?? $user->name) : $user->name,
                    'lokasi_pekerjaan_teks' => $validated['lokasi_pekerjaan_teks'],
                    'volume_nilai' => $validated['volume_nilai'],
                    'volume_satuan' => $validated['volume_satuan'],
                    'volume_teks' => $validated['volume_nilai'] . ' ' . $validated['volume_satuan'],
                    'uraian_kelompok_sasaran' => $validated['uraian_kelompok_sasaran'],
                    'manfaat' => $validated['manfaat'] ?? null,
                    'sasaran_miskin' => $validated['sasaran_miskin'] ?? false,
                    'sasaran_difabel' => $validated['sasaran_difabel'] ?? false,
                    'sasaran_anak' => $validated['sasaran_anak'] ?? false,
                    'sasaran_perempuan' => $validated['sasaran_perempuan'] ?? false,
                    'sasaran_lansia' => $validated['sasaran_lansia'] ?? false,
                    'pembiayaan_kelurahan' => $validated['pembiayaan_kelurahan'] ?? 0,
                    'pembiayaan_pd' => $validated['pembiayaan_pd'] ?? 0,
                    'pembiayaan_lain' => $validated['pembiayaan_lain'] ?? 0,
                    // Estimasi warga dan operator merupakan data terpisah.
                    // Tidak boleh berubah akibat perubahan sumber atau pembiayaan.
                    'estimasi_harga_warga' => $usulan->estimasi_harga_warga,
                    // Estimasi operator Kecamatan disimpan terpisah dari pembiayaan.
                    'estimasi_harga_operator' => $validated['sumber_usulan'] === 'KECAMATAN'
                        ? ($validated['estimasi_harga_operator'] ?? $usulan->estimasi_harga_operator)
                        : $usulan->estimasi_harga_operator,
                    'is_luar_pagu' => $request->boolean('is_luar_pagu'),
                    'id_kampung' => $validated['id_kampung'] ?? null,
                ]);

                // Update koordinat peta
                // ✅ Paksa Update Koordinat via Raw Statement (Sama seperti Kelurahan)
                if (!empty($validated['lokasi_pelapor']) && str_contains($validated['lokasi_pelapor'], 'POINT')) {
                    DB::statement("UPDATE usulan SET lokasi_pekerjaan = ST_GeomFromText(?, 4326) WHERE id = ?", [
                        $validated['lokasi_pelapor'], 
                        $usulan->id
                    ]);
                }
                
                // Update snapshot dari kamus jika item berubah
                if ($item) {
                    $usulan->applySnapshotFromKamus($item);
                }
            });

            // ✅ REDIRECT KEMBALI KE HALAMAN DETAIL DENGAN PARAMETER SUKSES
            return response()->json([
                'success' => true, 
                'redirect_url' => route('operator.kecamatan.detail', $usulan->id), 
                'message' => 'Usulan berhasil diperbarui.'
            ]);

        } catch (\Throwable $e) {
            \Log::error('Gagal update inisiatif: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function hapusInisiatif(Request $request, int $id)
    {
        $user = $request->user();
        $idWilayahScope = $this->idWilayahDiKecamatan($user);

        $usulan = Usulan::whereIn('id_wilayah', $idWilayahScope)
            ->whereNull('id_warga')
            ->where('sumber_usulan', 'KECAMATAN')
            ->findOrFail($id);

        if ($usulan->status->value === 'SELESAI' || $usulan->status->value === 'MASUK_REKAP_KOTA') {
            return back()->withErrors(['hapus' => 'Usulan yang sudah final tidak dapat dihapus.']);
        }

        try {
            DB::transaction(function () use ($usulan) {
                \App\Models\UsulanKeputusanKewenangan::where('id_usulan', $usulan->id)->delete();
                \App\Models\PenerusanSkpd::where('id_usulan', $usulan->id)->delete();
                \App\Models\RiwayatStatus::where('id_usulan', $usulan->id)->delete();
                
                $usulan->delete();
            });

            return redirect()->route('operator.kecamatan.semua')
                ->with('sukses', 'Usulan inisiatif berhasil dihapus.');
        } catch (\Throwable $e) {
            \Log::error('Gagal hapus usulan: ' . $e->getMessage());
            return back()->withErrors(['hapus' => 'Gagal menghapus usulan: ' . $e->getMessage()]);
        }
    }

    public function detail(Request $request, int $id)
    {
        $user = $request->user();
        $isAdmin = $user->role === \App\Enums\Role::ADMIN;
        $idWilayahScope = $isAdmin ? [] : $this->idWilayahDiKecamatan($user);

        $query = Usulan::with([
            'warga', 'itemKamus.kategori', 'wilayah.induk',
            'rekomendasiAi.itemKamus.kategori',
            'keputusanKewenangan.kriteria',
            'riwayatStatus',
            'penerusanSkpd.skpd',
            'penolakan',
        ]);

        if (! $isAdmin) {
            $query->whereIn('id_wilayah', $idWilayahScope);
        }

        $usulan = $query->findOrFail($id);

        $keputusanTerkini = $usulan->keputusanKewenangan()
            ->orderByDesc('diputuskan_pada')
            ->first();

        $usulan->kewenangan_terkini = $keputusanTerkini?->kewenangan?->value;

        // ✅ AMBIL WKT UNTUK MODAL EDIT WIZARD (fix: pin muncul)
        $usulanWkt = DB::table('usulan')
            ->where('id', $usulan->id)
            ->select(DB::raw('COALESCE(ST_AsText(lokasi_pekerjaan), ST_AsText(lokasi_pelapor)) as wkt'))
            ->value('wkt');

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

        $canProcess = ! $isAdmin && in_array($usulan->status->value, [
            StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
            StatusUsulan::DIVERIFIKASI->value,
            StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value,
        ]);

        $canKembalikanKeKelurahan = ! $isAdmin && in_array($usulan->status->value, [
            StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
            StatusUsulan::DIVERIFIKASI->value,
            StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value,
        ]);

        $canTarik = ! $isAdmin && $usulan->status === StatusUsulan::KEWENANGAN_KELURAHAN;

        $bisaUbahKeputusan = false;
        if (! $isAdmin && in_array($usulan->status->value, [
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

        // ✅ URL GEOJSON UNTUK BATAS WILAYAH DI PETA (fix: batas wilayah muncul)
        $kodeTenant = strtolower(app()->bound('tenant') ? app('tenant')->kode_tenant : 'yog');
        // Tambahkan ini di bawah $urlGeoKecamatan
        $urlGeoKelurahan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kelurahan.geojson']);
        $urlGeoKecamatan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kecamatan.geojson']);
        $urlGeoKampung = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kampung.geojson']);
        
        $namaKampung = $usulan->kampung?->nama ?? '';

        // ✅ Dibatasi: Hanya mengambil kampung di bawah kelurahan usulan ini
        $kampungList = \App\Models\Wilayah::where('level', 'KAMPUNG')
            ->where('id_induk', $usulan->id_wilayah) // <-- Kunci di id_wilayah usulan
            ->orderBy('nama')
            ->get();

        $dprList = \App\Models\User::where('role', \App\Enums\Role::DPR)->orderBy('name')->get();

        return view('operator.kecamatan.detail', compact(
            'usulan', 'usulanWkt', 'allItems', 'kriteriaByItem', 'allSkpd',
            'canProcess', 'canTarik', 'bisaUbahKeputusan', 'canKembalikanKeKelurahan',
            'urlGeoKelurahan', 'urlGeoKecamatan', 'urlGeoKampung', 'namaKampung', 'dprList',
            'kampungList',
        ));
    }

    public function putuskan(Request $request, int $id)
    {
        $user = $request->user();
        $idWilayahScope = $this->idWilayahDiKecamatan($user);

        $usulan = Usulan::whereIn('id_wilayah', $idWilayahScope)->findOrFail($id);

        if (!in_array($usulan->status->value, [
            \App\Enums\StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
            \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value, 
            \App\Enums\StatusUsulan::DIVERIFIKASI->value,
        ])) {
            return back()->withErrors(['error' => 'Usulan tidak dalam status yang bisa diputuskan.']);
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
            $rules['alasan_override'] = 'required|string|min:5';

            if ($request->input('kewenangan_manual') === 'SKPD') {
                $rules['id_skpd_manual'] = 'required|exists:skpd,id';
            }
        }

        $validated = $request->validate($rules);

        try {
            if (!empty($validated['id_item_kamus']) && $usulan->id_item_kamus !== $validated['id_item_kamus']) {
                $usulan->forceFill(['id_item_kamus' => $validated['id_item_kamus']])->save();
            }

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
            } elseif ($mode === 'manual') {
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
        $idWilayahScope = $this->idWilayahDiKecamatan($user);
        $usulan = Usulan::whereIn('id_wilayah', $idWilayahScope)->findOrFail($id);

        $allowed = [
            StatusUsulan::KEWENANGAN_KECAMATAN->value,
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
                    "Ubah keputusan oleh " . label_wilayah() . " (Human Error)",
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
        $idWilayahScope = $this->idWilayahDiKecamatan($user);
        $usulan = Usulan::whereIn('id_wilayah', $idWilayahScope)->findOrFail($id);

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
        $idWilayahScope = $this->idWilayahDiKecamatan($user);
        $usulan = Usulan::whereIn('id_wilayah', $idWilayahScope)->findOrFail($id);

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
                    'pesan' => label_wilayah() . " minta perbaikan konsep: {$validated['alasan']}",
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

    public function teruskanKeKelurahan(Request $request, int $id)
    {
        $user = $request->user();
        $idKelurahan = $this->idKelurahanDiKecamatan($user);
        
        $permintaan = KonsepPermintaanPerbaikan::whereHas('konsepKelurahan', function ($q) use ($idKelurahan) {
            $q->whereIn('id_wilayah', $idKelurahan);
        })->findOrFail($id);

        if ($permintaan->asal_permintaan !== 'BAPPEDA') {
            return back()->withErrors(['error' => 'Hanya permintaan dari Bappeda yang bisa diteruskan.']);
        }

        // Ubah asal_permintaan menjadi KECAMATAN (agar diproses oleh Kelurahan)
        $permintaan->update(['asal_permintaan' => 'KECAMATAN']);

        // Kirim Notif ke Kelurahan
        $operatorKelurahan = \App\Models\User::where('role', 'OP_KELURAHAN')
            ->where('id_wilayah', $permintaan->konsepKelurahan?->id_wilayah)
            ->where('aktif', true)
            ->get();

        foreach ($operatorKelurahan as $op) {
            \App\Models\Notifikasi::create([
                'id_user' => $op->id,
                'id_usulan' => null,
                'jenis' => 'KONSEP_PERMINTAAN_PERBAIKAN',
                'pesan' => label_wilayah() . " meneruskan permintaan perbaikan dari Bappeda. Mohon segera ditindaklanjuti.",
                'url' => route('operator.kelurahan.konsep'),
                'kanal' => 'IN_APP',
                'terkirim_pada' => now(),
            ]);
        }

        return back()->with('sukses', 'Permintaan perbaikan berhasil diteruskan ke ' . label_kelurahan() . '.');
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

        // ✅ TAMBAHKAN INI: Otomatis verifikasi konsep induknya juga
        $konsepInduk = $permintaan->konsepKelurahan;
        if ($konsepInduk && $konsepInduk->status === \App\Enums\StatusKonsep::DISEPAKATI_FORUM) {
            $konsepInduk->update([
                'status' => \App\Enums\StatusKonsep::DIVERIFIKASI_KECAMATAN,
                'diverifikasi_kecamatan_oleh' => $user->id,
                'diverifikasi_kecamatan_pada' => now(),
            ]);
        }

        // ✅ SELALU kirim notifikasi ke Bappeda setelah Kecamatan verifikasi
        try {
            $operatorBappeda = \App\Models\User::where('role', \App\Enums\Role::BAPPEDA)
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

        /*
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
        */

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
        $idWilayahScope = $this->idWilayahDiKecamatan(auth()->user());
        $usulans = Usulan::whereIn('id_wilayah', $idWilayahScope)->get();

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
        $idWilayahScope = $this->idWilayahDiKecamatan($user);
        $usulan = Usulan::whereIn('id_wilayah', $idWilayahScope)->findOrFail($id);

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
            'catatan' => "Dikembalikan oleh " . label_wilayah() . ": " . $request->catatan_pengembalian,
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
                    'pesan' => "Usulan dikembalikan ke " . label_kelurahan() . "\n\nUsulan {$usulan->kode_ayo} dikembalikan oleh " . label_wilayah() . ". Catatan: {$request->catatan_pengembalian}",
                    'url' => route('operator.kelurahan.detail', $usulan->id),
                    'kanal' => 'IN_APP',
                    'terkirim_pada' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            \Log::warning('Gagal kirim notifikasi pengembalian: ' . $e->getMessage());
        }

        return back()->with('sukses', 'Usulan telah dikembalikan ke ' . label_kelurahan() . ' untuk diperbaiki.');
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
        $statusValid = [
            \App\Enums\StatusUsulan::KEWENANGAN_KELURAHAN->value, // ✅ Tambahan Baru
            \App\Enums\StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
            \App\Enums\StatusUsulan::DITERUSKAN_KE_SKPD->value,
            \App\Enums\StatusUsulan::KEWENANGAN_KECAMATAN->value,
        ];

        // 1. Ambil data usulan per Kelurahan
        foreach ($kelurahans as $kel) {
            $konsep = \App\Models\KonsepKelurahan::where('id_wilayah', $kel->id)
                ->where('tahun_siklus', $tahun)
                ->first();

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

        // 2. Ambil data usulan tingkat Kecamatan (Inisiatif Kecamatan)
        $usulansKecamatan = \App\Models\Usulan::with(['itemKamus', 'penerusanSkpd.skpd'])
            ->where('id_wilayah', $idKecamatan)
            ->whereIn('status', $statusValid)
            ->orderBy('id_item_kamus')
            ->get();

        $wilayah = $user->wilayah;
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('operator.kecamatan.pdf.form3', compact('user', 'dataKelurahan', 'usulansKecamatan', 'tahun', 'wilayah'))
            ->setPaper('a4', 'landscape');

        return $pdf->stream('Form-3-Musrenbang-' . str_replace(' ', '-', $user->wilayah?->nama) . '.pdf');
    }

    public function petaUsulanIframe($id)
    {
        $user = auth()->user();
        $isAdmin = $user->role === \App\Enums\Role::ADMIN;

        $query = Usulan::query();
        if (! $isAdmin) {
            $query->whereIn('id_wilayah', $this->idWilayahDiKecamatan($user));
        }

        $usulan = $query->findOrFail($id);

        $lokasiWkt = \Illuminate\Support\Facades\DB::table('usulan')
            ->where('id', $usulan->id)
            ->select(\Illuminate\Support\Facades\DB::raw('COALESCE(ST_AsText(lokasi_pekerjaan), ST_AsText(lokasi_pelapor)) as wkt'))
            ->value('wkt');

        // ✅ TAMBAH: URL GeoJSON + nama wilayah dari data usulan (Opsi B per capsule v31.0)
        $kodeTenant = strtolower(app()->bound('tenant') ? app('tenant')->kode_tenant : 'yog');
        $urlGeoKelurahan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kelurahan.geojson']);
        $urlGeoKecamatan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kecamatan.geojson']);
        $urlGeoKampung = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kampung.geojson']);
        
        $namaKampung = $usulan->kampung?->nama ?? '';
        $namaKelurahan = $usulan->wilayah?->nama ?? '';
        $namaKecamatan = $usulan->wilayah?->induk?->nama ?? '';

        return view('operator.kecamatan.map-iframe', compact(
            'lokasiWkt', 'urlGeoKelurahan', 'urlGeoKecamatan', 'namaKelurahan', 'namaKecamatan',
            'urlGeoKampung', 'namaKampung'
        ));
    }

    public function cariWarga(Request $request)
    {
        $user = $request->user();
        $search = $request->query('q');
        $idKelurahan = $this->idKelurahanDiKecamatan($user);

        if (strlen($search) < 3) {
            return response()->json([]);
        }

        $wargas = \App\Models\User::where('role', \App\Enums\Role::WARGA)
            ->whereIn('id_wilayah', $idKelurahan) // ✅ Cari di semua kelurahan dalam kecamatan
            ->where(function($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                  ->orWhere('nik', 'ilike', "%{$search}%");
            })
            ->limit(20)
            ->get(['id', 'name', 'nik', 'id_kampung', 'id_wilayah']); // ✅ Ambil id_wilayah juga

        return response()->json($wargas);
    }
}