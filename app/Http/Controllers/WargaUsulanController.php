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

    public function edit($id)
    {
        $usulan = \App\Models\Usulan::where('id_warga', auth()->id())->findOrFail($id);
        
        // Hanya bisa diedit jika masih USULAN_BARU
        if ($usulan->status->value !== \App\Enums\StatusUsulan::USULAN_BARU->value) {
            return back()->withErrors(['error' => 'Usulan ini sudah diproses oleh ' . label_kelurahan() . ' dan tidak dapat diedit.']);
        }

        // Redirect ke form input dengan membawa data usulan (menggunakan session draft)
        session(['edit_usulan_id' => $usulan->id]);
        session(['usulan_baru' => [
            'permasalahan' => $usulan->permasalahan,
            'id_kamus' => $usulan->id_item_kamus,
        ]]);

        return redirect()->route('warga.usulan.konfirmasi');
    }

    public function destroy($id)
    {
        $usulan = \App\Models\Usulan::where('id_warga', auth()->id())->findOrFail($id);
        
        if ($usulan->status->value !== \App\Enums\StatusUsulan::USULAN_BARU->value) {
            return back()->withErrors(['error' => 'Usulan ini sudah diproses dan tidak dapat dihapus.']);
        }

        // Hapus relasi jika ada, lalu hapus usulan
        \App\Models\RiwayatStatus::where('id_usulan', $usulan->id)->delete();
        $usulan->delete();

        return back()->with('sukses', 'Usulan berhasil dihapus.');
    }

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
        
        // FIX: Ambil konfigurasi berdasarkan tahun siklus aktif (2028)
        $tahun = tahun_siklus_aktif();
        $konfigurasi = KonfigurasiSiklus::where('tahun_siklus', $tahun)->first();

        if (! $konfigurasi) {
            return redirect()->route('warga.beranda')
                ->withErrors(['siklus' => "Belum ada siklus Musrenbang aktif untuk tahun {$tahun}. Hubungi Bappeda."]);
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
        $tahun = tahun_siklus_aktif();
        
        // Ambil data kamus
        $kamus = null;
        if (!empty($data['id_kamus'])) {
            $kamus = \App\Models\ItemKamusUsulan::find($data['id_kamus']);
        }

        $editUsulanId = session('edit_usulan_id');
        $editUsulan = $editUsulanId ? \App\Models\Usulan::find($editUsulanId) : null;

        return view('warga.usulan.konfirmasi', compact('data', 'kamus', 'editUsulan'));
    }

    // 3. Menyimpan usulan secara final ke database (Create / Update)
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
        $tahun = tahun_siklus_aktif();

        // Validasi item kamus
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

        // Siapkan array data yang akan disimpan (untuk Create maupun Update)
        $dataToSave = [
            'id_item_kamus' => $itemKamus?->id,
            'id_kategori_item' => $idKategori,
            'permasalahan' => $data['permasalahan'],
            'lokasi_pekerjaan_teks' => $request->lokasi_pekerjaan_teks,
            'contact_person' => $request->contact_person,
            'contact_hp' => $request->contact_hp,
            'volume_nilai' => $request->volume,
            'volume_satuan' => $request->satuan,
            'volume_teks' => trim($request->volume . ' ' . $request->satuan),
        ];

        // Cek apakah ini proses EDIT atau CREATE
        $editId = session('edit_usulan_id');

        try {
            if ($editId) {
                // ==========================================
                // SKENARIO UPDATE (Warga mengedit usulan lama)
                // ==========================================
                $usulan = \App\Models\Usulan::where('id_warga', $user->id)->findOrFail($editId);
                
                // Pastikan statusnya masih USULAN_BARU (belum diproses Kelurahan)
                if ($usulan->status->value !== \App\Enums\StatusUsulan::USULAN_BARU->value) {
                    session()->forget(['usulan_baru', 'edit_usulan_id']);
                    return redirect()->route('warga.beranda')
                        ->withErrors(['error' => 'Usulan ini sudah diproses oleh Kelurahan dan tidak dapat diedit.']);
                }

                $usulan->update($dataToSave);
                $pesanSukses = 'Usulan berhasil diperbarui.';

            } else {
                // ==========================================
                // SKENARIO CREATE (Warga membuat usulan baru)
                // ==========================================
                $kodeAyo = 'AYO-' . strtoupper(substr(app('tenant')->kode_tenant ?? 'YOG', 0, 3)) . '-' . $tahun . '-' . strtoupper(substr(uniqid(), -5));

                $usulan = \App\Models\Usulan::create(array_merge($dataToSave, [
                    'tenant_id' => $tenantId,
                    'kode_ayo' => $kodeAyo,
                    'tahun_siklus' => $tahun,
                    'id_warga' => $user->id,
                    'id_wilayah' => $user->id_wilayah,
                    'sumber_usulan' => \App\Enums\SumberUsulan::WARGA,
                    'status' => \App\Enums\StatusUsulan::USULAN_BARU,
                ]));
                
                $pesanSukses = 'Usulan berhasil dibuat.';
            }

            // SNAPSHOT v17.0 (Lakukan untuk Create maupun Update)
            if ($usulan->id_item_kamus && $itemKamus) {
                $usulan->applySnapshotFromKamus($itemKamus);
            }

            // ==========================================
            // NOTIFIKASI (Hanya kirim jika ini usulan BARU)
            // ==========================================
            if (! $editId) {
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
                                'kode_ayo'     => $usulan->kode_ayo,
                                'nama_warga'   => $user->name,
                                'nik'          => $user->nik ?? '-',
                                'no_hp'        => $user->no_hp ?? '-',
                                'judul_usulan' => \Illuminate\Support\Str::limit($data['permasalahan'], 60),
                            ]
                        );
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning('Gagal kirim notifikasi USULAN_BARU', [
                            'usulan_id' => $usulan->id,
                            'error'     => $e->getMessage(),
                        ]);
                    }
                }
            }

            // Bersihkan SESSION
            session()->forget(['usulan_baru', 'edit_usulan_id']);

            // ==========================================
            // REDIRECT BERDASARKAN AKSI (EDIT vs CREATE)
            // ==========================================
            if ($editId) {
                // Jika sedang edit, kembali ke halaman Detail Usulan
                return redirect()->route('cek-status.detail', $usulan->kode_ayo)
                    ->with('sukses', 'Usulan Anda berhasil diperbarui.');
            }

            // Jika usulan baru, ke halaman Sukses
            return redirect()->route('warga.usulan.sukses', $usulan->kode_ayo)
                ->with('sukses', $pesanSukses);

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
            $tahunKamus = tahun_siklus_aktif();

            $adaKamusTahunIni = \App\Models\ItemKamusUsulan::where('tahun_kamus', $tahunKamus)
                ->where('aktif', true)
                ->exists();

            if (! $adaKamusTahunIni) {
                return response()->json([
                    'error' => "Kamus tahun {$tahunKamus} belum tersedia. Hubungi operator untuk informasi jadwal.",
                ], 422);
            }

            // 2. Minta Top 20 rekomendasi (bukan hanya 3)
            $aiSvc = app(\App\Services\AiMatchingService::class);
            $rawRekomendasi = $aiSvc->cariTopN($request->text, $tahunKamus, 20);

            if ($rawRekomendasi->isEmpty()) {
                return response()->json([]);
            }

            // 3. Filter: Hanya ambil yang similarity >= 0.50 (50%)
            // Catatan: Asumsi $row->similarity bernilai 0.0 s.d 1.0
            $filtered = $rawRekomendasi->filter(function ($row) {
                return $row->similarity >= 0.50;
            });

            // 4. Jika ada yang di atas 50%, gunakan itu. 
            // Jika tidak ada yang di atas 50%, kembalikan ke 3 teratas (fallback).
            $rekomendasi = $filtered->isNotEmpty() 
                ? $filtered 
                : $rawRekomendasi->take(3);

            // 5. Ambil model asli untuk mendapatkan kewenangan
            $ids = $rekomendasi->pluck('id')->toArray();
            $models = \App\Models\ItemKamusUsulan::whereIn('id', $ids)
                ->with(['kategori', 'kriteria'])
                ->get()
                ->keyBy('id');

            $results = [];
            foreach ($rekomendasi as $row) {
                $item = $models->get($row->id);
                if (!$item) continue;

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