<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUsulanRequest;
use App\Models\KategoriItem;
use App\Models\KonfigurasiSiklus;
use App\Services\AiMatchingService;
use App\Services\UsulanService;
use Illuminate\Http\Request;

class WargaUsulanController extends Controller
{
    public function __construct(
        private UsulanService $usulan,
        private AiMatchingService $ai,
    ) {}

    /**
     * Guard v17.0: pastikan kamus tahun aktif sudah dibuka.
     * Return view/redirect jika belum, atau null jika boleh lanjut.
     */
    private function guardKamusDibuka(?string $redirectTo = null)
    {
        $tahun = tahun_siklus_aktif();

        if (\App\Models\KamusTahun::terbukaUntuk($tahun)) {
            return null;
        }

        $pesan = "Kamus tahun {$tahun} belum dibuka. Hubungi operator {$this->labelWilayah()} untuk informasi jadwal.";

        if ($redirectTo) {
            return redirect()->route($redirectTo)->with('error', $pesan);
        }

        return view('warga.usulan.kamus-tertutup', compact('tahun', 'pesan'));
    }

    private function labelWilayah(): string
    {
        return strtolower(label_wilayah());
    }

    /**
     * Form input usulan.
     */
    public function formInput()
    {
        // GUARD v17.0
        if ($guard = $this->guardKamusDibuka()) {
            return $guard;
        }
        
        $konfigurasi = KonfigurasiSiklus::aktif();

        if (! $konfigurasi) {
            return redirect()->route('warga.beranda')
                ->withErrors(['siklus' => 'Belum ada siklus Musrenbang aktif. Hubungi Bappeda.']);
        }

        $hariIni = now()->startOfDay();
        if ($hariIni->lt($konfigurasi->window_mulai) || $hariIni->gt($konfigurasi->window_akhir)) {
            return redirect()->route('warga.beranda')
                ->withErrors([
                    'siklus' => 'Periode pengusulan sudah ditutup atau belum dibuka. '
                        . 'Dibuka: ' . $konfigurasi->window_mulai->format('d M Y')
                        . ' — ' . $konfigurasi->window_akhir->format('d M Y') . '.',
                ]);
        }

        return view('warga.usulan.input', [
            'konfigurasi' => $konfigurasi,
            'kelurahan' => $this->usulan->getDaftarKelurahan(),
            'warga' => auth()->user(),
        ]);
    }

    // 1. Menangkap data dari form input, simpan ke session, arahkan ke konfirmasi
    public function rekomendasi(Request $request)
    {
        $request->validate([
            'permasalahan' => 'required|string|min:10',
            'id_kamus' => 'nullable|exists:item_kamus_usulan,id'
        ]);

        // Simpan ke session
        session([
            'usulan_baru' => [
                'permasalahan' => $request->permasalahan,
                'id_kamus' => $request->id_kamus,
            ]
        ]);

        return redirect()->route('warga.usulan.konfirmasi');
    }

    // 2. Menampilkan form konfirmasi (Lokasi, Volume, dll)
    public function konfirmasi(Request $request)
    {
        // GUARD v17.0 (defensive — user bisa skip URL)
        if ($guard = $this->guardKamusDibuka('warga.usulan.input')) {
            return $guard;
        }
        
        if (!session()->has('usulan_baru')) {
            return redirect()->route('warga.usulan.input')->withErrors(['sesi' => 'Sesi berakhir, silakan isi ulang.']);
        }

        $data = session('usulan_baru');
        
        // Jika user memilih kamus, ambil data kamusnya untuk ditampilkan
        $kamus = null;
        if (!empty($data['id_kamus'])) {
            $kamus = \App\Models\ItemKamusUsulan::find($data['id_kamus']);
        }

        return view('warga.usulan.konfirmasi', compact('data', 'kamus'));
    }

    // 3. Menyimpan usulan secara final ke database
    public function simpan(Request $request)
    {
        // GUARD v17.0
        if ($guard = $this->guardKamusDibuka('warga.usulan.input')) {
            return $guard;
        }

        $data = session('usulan_baru');
        if (!$data) {
            return redirect()->route('warga.usulan.input')->withErrors(['sesi' => 'Sesi berakhir, silakan isi ulang.']);
        }

        $request->validate([
            'lokasi_pekerjaan_teks' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:100',
            'contact_hp' => 'nullable|string|max:20',
            'volume' => 'nullable|numeric|min:1',
            'satuan' => 'nullable|string|max:50',
        ]);

        $user = $request->user();
        $tenantId = $user->tenant_id;

        // FIX v17.1: pakai helper, BUKAN max() dari tabel usulan
        $tahun = tahun_siklus_aktif();

        // FIX v17.1: validasi item kamus harus dari tahun yang sama
        $idItemKamus = $data['id_item_kamus'] ?? $data['id_kamus'] ?? null;
        $itemKamus = null;
        $idKategori = null;

        if ($idItemKamus) {
            $itemKamus = \App\Models\ItemKamusUsulan::find($idItemKamus);

            if (! $itemKamus) {
                return redirect()->route('warga.usulan.input')
                    ->withErrors(['id_item_kamus' => 'Item kamus tidak ditemukan. Silakan pilih ulang.']);
            }

            if ((int) $itemKamus->tahun_kamus !== (int) $tahun) {
                return redirect()->route('warga.usulan.input')
                    ->withErrors([
                        'id_item_kamus' => "Item kamus yang dipilih dari tahun {$itemKamus->tahun_kamus}, padahal siklus aktif tahun {$tahun}. Silakan pilih ulang dari kamus tahun {$tahun}.",
                    ]);
            }

            $idKategori = $itemKamus->id_kategori_item;
        }

        try {
            // Buat Kode AYO
            $kodeAyo = 'AYO-' . strtoupper(substr(app('tenant')->kode_tenant ?? 'YOG', 0, 3)) . '-' . $tahun . '-' . strtoupper(substr(uniqid(), -5));

            $usulan = \App\Models\Usulan::create([
                'tenant_id' => $tenantId,
                'kode_ayo' => $kodeAyo,
                'tahun_siklus' => $tahun,
                'id_warga' => $user->id,
                'id_wilayah' => $user->id_wilayah,
                'sumber_usulan' => \App\Enums\SumberUsulan::WARGA,
                'id_item_kamus' => $itemKamus?->id,
                'id_kategori_item' => $idKategori,
                'permasalahan' => $data['permasalahan'],
                'lokasi_pekerjaan_teks' => $request->lokasi_pekerjaan_teks,
                'contact_person' => $request->contact_person,
                'contact_hp' => $request->contact_hp,
                'volume_nilai' => $request->volume,
                'volume_satuan' => $request->satuan,
                'volume_teks' => trim($request->volume . ' ' . $request->satuan),
                'status' => \App\Enums\StatusUsulan::USULAN_BARU,
            ]);

            // SNAPSHOT v17.0
            if ($usulan->id_item_kamus && $itemKamus) {
                $usulan->applySnapshotFromKamus($itemKamus);
            }

            // Kirim notifikasi ke Operator Kelurahan
            $operatorKelurahan = \App\Models\User::where('role', \App\Enums\Role::OP_KELURAHAN)
                ->where('id_wilayah', $user->id_wilayah)
                ->first();

            if ($operatorKelurahan) {
                try {
                    app(\App\Services\NotifikasiService::class)->kirim(
                        jenis: \App\Enums\JenisNotifikasi::USULAN_BARU,
                        user: $operatorKelurahan,
                        usulan: $usulan,
                        data: [
                            'kode_ayo'     => $kodeAyo,
                            'nama_warga'   => $user->name,
                            'nik'          => $user->nik ?? '-',
                            'no_hp'        => $user->no_hp ?? '-',
                            'judul_usulan' => \Illuminate\Support\Str::limit($data['permasalahan'], 60),
                        ]
                    );
                } catch (\Throwable $e) {
                    // Notifikasi gagal tidak boleh membatalkan usulan yang sudah tersimpan
                    \Illuminate\Support\Facades\Log::warning('Gagal kirim notifikasi USULAN_BARU', [
                        'usulan_id' => $usulan->id,
                        'error'     => $e->getMessage(),
                    ]);
                }
            }

            session()->forget('usulan_baru');

            return redirect()->route('warga.usulan.sukses', $kodeAyo);

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Simpan Usulan Error: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Terjadi kesalahan sistem: ' . $e->getMessage()])->withInput();
        }
    }
    
    /**
     * Halaman sukses.
     */
    public function sukses(string $kode)
    {
        // FIX v17.1: pakai kode_ayo (bukan kode_unik_warga yang sudah deprecated)
        $usulan = \App\Models\Usulan::where('kode_ayo', $kode)->first();

        if (! $usulan) {
            return redirect()->route('warga.beranda')
                ->withErrors(['kode' => 'Usulan dengan kode tersebut tidak ditemukan.']);
        }

        // Security check: pastikan usulan milik warga yang sedang login
        if (auth()->check() && $usulan->id_warga !== auth()->id()) {
            abort(403, 'Anda tidak berhak mengakses usulan ini.');
        }

        return view('warga.usulan.sukses', [
            'usulan' => $usulan,
            'kode'   => $usulan->kode_ayo,  // FIX: pass $kode explicitly
        ]);
    }

    public function apiRekomendasi(Request $request)
    {
        // 1. Pastikan tenant aktif
        if (auth()->check() && auth()->user()->tenant_id) {
            $tenant = \App\Models\Tenant::find(auth()->user()->tenant_id);
            if ($tenant) app()->instance('tenant', $tenant);
        }

        $request->validate(['text' => 'required|string|min:10']);

        try {
            // FIX v17.1: pakai tahun siklus aktif, BUKAN max() dari tabel
            // (Bug lama: ItemKamusUsulan::max('tahun_kamus') mengembalikan 2029 setelah clone Phase 2)
            $tahunKamus = tahun_siklus_aktif();

            // Cek apakah tahun aktif punya item kamus aktif
            $adaKamusTahunIni = \App\Models\ItemKamusUsulan::where('tahun_kamus', $tahunKamus)
                ->where('aktif', true)
                ->exists();

            if (! $adaKamusTahunIni) {
                return response()->json([
                    'error' => "Kamus tahun {$tahunKamus} belum tersedia. Hubungi operator untuk informasi jadwal.",
                ], 422);
            }

            // 2. Panggil AI dengan tahun aktif
            $aiSvc = app(\App\Services\AiMatchingService::class);
            $rekomendasi = $aiSvc->cariTopN($request->text, $tahunKamus, 3);

            if ($rekomendasi->isEmpty()) {
                return response()->json([]);
            }

            // 3. Ambil model asli untuk mendapatkan kewenangan
            $ids = $rekomendasi->pluck('id')->toArray();
            $models = \App\Models\ItemKamusUsulan::whereIn('id', $ids)
                ->with(['kategori', 'kriteria'])
                ->get()
                ->keyBy('id');

            $results = [];
            foreach ($rekomendasi as $row) {
                $item = $models->get($row->id);
                if (!$item) continue;

                // Ambil kewenangan dari kriteria (jika ada)
                $kewenanganLabel = '—';
                $kriteria = $item->kriteria->first();
                if ($kriteria && $kriteria->kewenangan_hasil) {
                    $kewenanganLabel = $kriteria->kewenangan_hasil->value ?? $kriteria->kewenangan_hasil;
                }

                $results[] = [
                    'id' => $item->id,
                    'nama_item' => $item->nama_item,
                    'kategori' => $item->kategori?->nama_kategori ?? 'Umum',
                    'kewenangan' => str_replace('_', ' ', (string) $kewenanganLabel),
                    'similarity' => round($row->similarity * 100, 1) . '%',
                ];
            }

            return response()->json($results);

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('API AI Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}