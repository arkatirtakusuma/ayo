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
        
        if ($usulan->status->value !== \App\Enums\StatusUsulan::USULAN_BARU->value) {
            return back()->withErrors(['error' => 'Usulan ini sudah diproses oleh ' . label_kelurahan() . ' dan tidak dapat diedit.']);
        }

        // Ambil koordinat lama (WKT)
        $lokasiWkt = \Illuminate\Support\Facades\DB::table('usulan')
            ->where('id', $usulan->id)
            ->select(\Illuminate\Support\Facades\DB::raw('ST_AsText(COALESCE(lokasi_pekerjaan, lokasi_pelapor)) as wkt'))
            ->value('wkt');

        session(['edit_usulan_id' => $usulan->id]);
        
        session(['usulan_baru' => [
            'permasalahan' => $usulan->permasalahan,
            'id_kamus' => $usulan->id_item_kamus,
            'volume_nilai' => $usulan->volume_nilai,
            'volume_satuan' => $usulan->volume_satuan,
            'estimasi_harga_warga' => $usulan->estimasi_harga_warga,
            'lokasi_pekerjaan_teks' => $usulan->lokasi_pekerjaan_teks,
            'lokasi_pelapor' => $lokasiWkt, // Masukkan WKT ke session
            'contact_person' => $usulan->contact_person,
            'contact_hp' => $usulan->contact_hp,
            'uraian_kelompok_sasaran' => $usulan->uraian_kelompok_sasaran,
            'sasaran_miskin' => $usulan->sasaran_miskin,
            'sasaran_difabel' => $usulan->sasaran_difabel,
            'sasaran_anak' => $usulan->sasaran_anak,
            'sasaran_perempuan' => $usulan->sasaran_perempuan,
            'sasaran_lansia' => $usulan->sasaran_lansia,
        ]]);

        return redirect()->route('warga.usulan.input');
    }

    public function destroy($id)
    {
        $usulan = \App\Models\Usulan::where('id_warga', auth()->id())->findOrFail($id);
        
        if ($usulan->status->value !== \App\Enums\StatusUsulan::USULAN_BARU->value) {
            return back()->withErrors(['error' => 'Usulan ini sudah diproses dan tidak dapat dihapus.']);
        }

        \App\Models\RiwayatStatus::where('id_usulan', $usulan->id)->delete();
        $usulan->delete();

        return back()->with('sukses', 'Usulan berhasil dihapus.');
    }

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

    public function formInput()
    {
        if ($guard = $this->guardKamusDibuka()) {
            return $guard;
        }
        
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

        // ✅ TAMBAHKAN INI: Ambil semua item kamus untuk pilihan manual
        $allKamus = \App\Models\ItemKamusUsulan::where('tahun_kamus', $tahun)
            ->where('aktif', true)
            ->with('kategori')
            ->get()
            ->sortBy(function ($item) {
                // Urutkan berdasarkan kode kategori (01, 02) lalu kode item (01.01, 01.02)
                $katCode = $item->kategori?->kode_kategori ?? '99';
                $itemCode = $item->kode ?? '99.99';
                return $katCode . '-' . $itemCode;
            });

        return view('warga.usulan.input', [
            'konfigurasi' => $konfigurasi,
            'kelurahan' => $this->usulan->getDaftarKelurahan(),
            'warga' => auth()->user(),
            'allKamus' => $allKamus, // <-- Kirim ke view
        ]);
    }

    public function rekomendasi(Request $request)
    {
        $request->validate([
            'permasalahan' => 'required|string|min:10',
            'id_kamus' => 'nullable|exists:item_kamus_usulan,id',
        ]);

        // Ambil data lama dari session (jika sedang edit)
        $dataLama = session('usulan_baru', []);

        // Gabungkan data lama dengan data baru dari Step 1
        session([
            'usulan_baru' => array_merge($dataLama, [
                'permasalahan' => $request->permasalahan,
                'id_kamus' => $request->id_kamus,
            ])
        ]);

        return redirect()->route('warga.usulan.konfirmasi');
    }

    public function konfirmasi(Request $request)
    {
        if ($guard = $this->guardKamusDibuka('warga.usulan.input')) {
            return $guard;
        }
        
        // ✅ PERBAIKAN: Jika session hilang, coba selamatkan data dari request sebelumnya (jika ada)
        if (!session()->has('usulan_baru')) {
            // Cek jika user mencoba me-refresh, mungkin datanya hilang. Beri pesan humanis.
            return redirect()->route('warga.usulan.input')
                ->withErrors(['sesi' => 'Waktu pengisian form Anda habis atau halaman ter-refresh. Silakan isi kembali permasalahan dan pilihan item kamus Anda.'])
                ->withInput();
        }

        $data = session('usulan_baru');
        $tahun = tahun_siklus_aktif();
        
        $kamus = null;
        if (!empty($data['id_kamus'])) {
            $kamus = \App\Models\ItemKamusUsulan::find($data['id_kamus']);
        }

        $editUsulanId = session('edit_usulan_id');
        $editUsulan = $editUsulanId ? \App\Models\Usulan::find($editUsulanId) : null;

        $editUsulanId = session('edit_usulan_id');
        $editUsulan = $editUsulanId ? \App\Models\Usulan::find($editUsulanId) : null;

        // ✅ TAMBAHKAN INI: URL GeoJSON Dinamis
        $kodeTenant = strtolower(app()->bound('tenant') ? app('tenant')->kode_tenant : 'yog');
        $urlGeoKelurahan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kelurahan.geojson']);
        $urlGeoKecamatan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kecamatan.geojson']);

        return view('warga.usulan.konfirmasi', compact('data', 'kamus', 'editUsulan', 'urlGeoKelurahan', 'urlGeoKecamatan'));
    }

    public function simpan(Request $request)
    {
        // GUARD: Cek sesi DULU sebelum validasi apapun
        $data = session('usulan_baru');
        if (!$data) {
            return redirect()->route('warga.usulan.input')
                ->withErrors(['sesi' => 'Data form usulan tidak ditemukan. Silakan isi ulang form dari awal.']);
        }

        if ($guard = $this->guardKamusDibuka('warga.usulan.input')) {
            return $guard;
        }

        // VALIDASI: Sesuaikan dengan nama field di View (volume_nilai & volume_satuan)
        $request->validate([
            'lokasi_pekerjaan_teks' => 'nullable|string|max:255', // Di view tidak required
            'contact_person' => 'required|string|max:100',
            'contact_hp' => 'required|string|max:20',
            'volume_nilai' => 'required|numeric|min:1',
            'volume_satuan' => 'required|string|max:50',
            'estimasi_harga_warga' => 'nullable|numeric|min:0',
        ]);

        $user = $request->user();
        $tenantId = $user->tenant_id;
        $tahun = tahun_siklus_aktif();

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

        // Susun data (Sesuaikan dengan field View)
        $dataToSave = [
            'id_item_kamus' => $itemKamus?->id,
            'id_kategori_item' => $idKategori,
            'permasalahan' => $data['permasalahan'],
            'lokasi_pekerjaan_teks' => $request->lokasi_pekerjaan_teks ?? '-',
            'contact_person' => $request->contact_person,
            'contact_hp' => $request->contact_hp,
            'volume_nilai' => $request->volume_nilai,
            'volume_satuan' => $request->volume_satuan,
            'volume_teks' => trim($request->volume_nilai . ' ' . $request->volume_satuan),
            'estimasi_harga_warga' => $request->estimasi_harga_warga,
        ];

        $editId = session('edit_usulan_id');

        try {
            if ($editId) {
                $usulan = \App\Models\Usulan::where('id_warga', $user->id)->findOrFail($editId);
                
                if ($usulan->status->value !== \App\Enums\StatusUsulan::USULAN_BARU->value) {
                    session()->forget(['usulan_baru', 'edit_usulan_id']);
                    return redirect()->route('warga.beranda')
                        ->withErrors(['error' => 'Usulan ini sudah diproses oleh ' . label_kelurahan() . ' dan tidak dapat diedit.']);
                }

                $usulan->update($dataToSave);
                $pesanSukses = 'Usulan berhasil diperbarui.';

            } else {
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

            // ✅ TAMBAHKAN INI: Simpan koordinat peta (PostGIS) via raw query agar pasti tersimpan
            if ($request->filled('lokasi_pelapor') && str_contains($request->lokasi_pelapor, 'POINT')) {
                \Illuminate\Support\Facades\DB::statement("UPDATE usulan SET lokasi_pelapor = ST_GeomFromText(?, 4326) WHERE id = ?", [
                    $request->lokasi_pelapor,
                    $usulan->id
                ]);
            }

            if ($usulan->id_item_kamus && $itemKamus) {
                $usulan->applySnapshotFromKamus($itemKamus);
            }

            if ($usulan->id_item_kamus && $itemKamus) {
                $usulan->applySnapshotFromKamus($itemKamus);
            }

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
                            ],
                            url: route('operator.kelurahan.detail', $usulan->id) // ✅ TAMBAHKAN INI
                        );
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning('Gagal kirim notifikasi USULAN_BARU', [
                            'usulan_id' => $usulan->id,
                            'error'     => $e->getMessage(),
                        ]);
                    }
                }
            }

            session()->forget(['usulan_baru', 'edit_usulan_id']);

            if ($editId) {
                return redirect()->route('cek-status.detail', $usulan->kode_ayo)
                    ->with('sukses', 'Usulan Anda berhasil diperbarui.');
            }

            return redirect()->route('warga.usulan.sukses', $usulan->kode_ayo)
                ->with('sukses', $pesanSukses);

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Simpan Usulan Error: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Terjadi kesalahan sistem: ' . $e->getMessage()])->withInput();
        }
    }

    public function sukses(string $kode)
    {
        $usulan = \App\Models\Usulan::where('kode_ayo', $kode)->first();

        if (! $usulan) {
            return redirect()->route('warga.beranda')
                ->withErrors(['kode' => 'Usulan dengan kode tersebut tidak ditemukan.']);
        }

        if (auth()->check() && $usulan->id_warga !== auth()->id()) {
            abort(403, 'Anda tidak berhak mengakses usulan ini.');
        }

        return view('warga.usulan.sukses', [
            'usulan' => $usulan,
            'kode'   => $usulan->kode_ayo,
        ]);
    }

    public function apiRekomendasi(Request $request)
    {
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

            $aiSvc = app(\App\Services\AiMatchingService::class);
            
            // Ambil Top 10 kandidat dari Vector Search (dikurangi dari 15 agar AI tidak timeout)
            $rawRekomendasi = $aiSvc->cariTopN($request->text, $tahunKamus, 10);

            if ($rawRekomendasi->isEmpty()) {
                return response()->json([]);
            }

            // Ambil model lengkapnya untuk membaca keywords & definisi
            $ids = $rawRekomendasi->pluck('id')->toArray();
            $models = \App\Models\ItemKamusUsulan::whereIn('id', $ids)
                ->with(['kategori', 'kriteria'])
                ->get()
                ->keyBy('id');

            // Gabungkan model ke dalam collection hasil vector
            $kandidat = $rawRekomendasi->map(function ($row) use ($models) {
                $item = $models->get($row->id);
                $row->nama_item = $item->nama_item;
                $row->keywords = $item->keywords;
                $row->definisi_operasional = $item->definisi_operasional;
                $row->kategori_data = $item->kategori;
                $row->kriteria_data = $item->kriteria;
                return $row;
            });

            // 2. Reranking menggunakan LLM
            $rekomendasiFinal = $aiSvc->rerankDenganLLM($request->text, $kandidat);

            // 3. Filter (LLM biasanya memberikan skor tinggi untuk yang relevan)
            $filtered = $rekomendasiFinal->filter(function ($row) {
                return $row->similarity >= 0.70; // Threshold 60% setelah LLM
            });

            if ($filtered->isEmpty()) {
                return response()->json([
                    'status' => 'empty',
                    'message' => 'AI belum menemukan program yang sangat cocok. Silakan pilih secara manual dari daftar kategori.'
                ]);
            }

            // Ambil maksimal 5 rekomendasi terbaik
            $rekomendasi = $filtered->take(5);

            $results = [];
            foreach ($rekomendasi as $row) {
                $item = $row->kategori_data; // Ini objek KategoriItem
                $kriteria = $row->kriteria_data->first();

                $kewenanganLabel = '—';
                if ($kriteria && $kriteria->kewenangan_hasil) {
                    $kewenanganLabel = $kriteria->kewenangan_hasil->value ?? $kriteria->kewenangan_hasil;
                }

                $results[] = [
                    'id' => $row->id,
                    'nama_item' => $row->nama_item,
                    'kategori' => $item?->nama_kategori ?? 'Umum',
                    'kewenangan' => str_replace('_', ' ', (string) $kewenanganLabel),
                    'similarity' => round($row->similarity * 100, 1) . '%',
                    'alasan' => $row->alasan_ai ?? null,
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