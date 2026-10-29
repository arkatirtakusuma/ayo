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
     * Form input usulan.
     */
    public function formInput()
    {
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

    /**
     * Cari rekomendasi AI dari teks yang diisi warga.
     */
    public function rekomendasi(Request $request)
    {
        $validated = $request->validate([
            'permasalahan' => 'required|string|min:20|max:2000',
            'lokasi_pekerjaan_teks' => 'required|string|max:500',
            'manfaat' => 'nullable|string|max:1000',
        ]);
    
        $konfigurasi = KonfigurasiSiklus::aktif();
        if (! $konfigurasi) {
            return redirect()->route('warga.usulan.input')
                ->withErrors(['siklus' => 'Siklus tidak aktif.']);
        }
    
        try {
            $hasil = $this->ai->cariTopN(
                $validated['permasalahan'],
                $konfigurasi->tahun_siklus,
                3,
            );
        } catch (\Throwable $e) {
            \Log::warning('AI matching gagal', ['error' => $e->getMessage()]);
            $hasil = collect();
        }
    
        // Simpan seluruh input ke session
        session(['usulan_draft' => $validated]);
    
        return view('warga.usulan.rekomendasi', [
            'hasil' => $hasil,
            'input' => $validated,
        ]);
    }

    /**
     * Konfirmasi sebelum submit.
     */
    public function konfirmasi(Request $request)
    {
        $validator = \Validator::make($request->all(), [
            'permasalahan' => 'required|string|min:20|max:2000',
            'manfaat' => 'nullable|string|max:1000',
            'uraian_kelompok_sasaran' => 'nullable|string|max:500',
            'id_kategori_item' => 'required|exists:kategori_item,id',
            'id_item_kamus' => 'nullable|exists:item_kamus_usulan,id',
            'lokasi_pekerjaan_teks' => 'required|string|max:500',
            'contact_person' => 'nullable|string|max:100',
            'contact_hp' => 'nullable|string|max:20',
        ]);

        if ($validator->fails()) {
            \Log::warning('Validasi konfirmasi gagal', [
                'errors' => $validator->errors()->toArray(),
                'input' => $request->all(),
            ]);

            return redirect()->route('warga.usulan.input')
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();

        $validated['sasaran_miskin'] = $request->boolean('sasaran_miskin');
        $validated['sasaran_difabel'] = $request->boolean('sasaran_difabel');
        $validated['sasaran_anak'] = $request->boolean('sasaran_anak');
        $validated['sasaran_perempuan'] = $request->boolean('sasaran_perempuan');
        $validated['sasaran_lansia'] = $request->boolean('sasaran_lansia');

        $kategori = KategoriItem::find($validated['id_kategori_item']);
        $item = $validated['id_item_kamus']
            ? \App\Models\ItemKamusUsulan::find($validated['id_item_kamus'])
            : null;

        session(['usulan_final' => $validated]);

        return view('warga.usulan.konfirmasi', [
            'data' => $validated,
            'kategori' => $kategori,
            'item' => $item,
        ]);
    }

    /**
     * Submit final.
     */
    public function simpan(Request $request)
    {
        $draft = session('usulan_final');
        if (! $draft) {
            return redirect()->route('warga.usulan.input')
                ->withErrors(['sesi' => 'Sesi berakhir. Silakan isi ulang.']);
        }
    
        // Override field yang bisa diedit di halaman konfirmasi
        $draft['sasaran_miskin'] = $request->boolean('sasaran_miskin');
        $draft['sasaran_difabel'] = $request->boolean('sasaran_difabel');
        $draft['sasaran_anak'] = $request->boolean('sasaran_anak');
        $draft['sasaran_perempuan'] = $request->boolean('sasaran_perempuan');
        $draft['sasaran_lansia'] = $request->boolean('sasaran_lansia');
    
        if ($request->filled('contact_person')) {
            $draft['contact_person'] = $request->input('contact_person');
        }
        if ($request->filled('contact_hp')) {
            $draft['contact_hp'] = $request->input('contact_hp');
        }
    
        // Geotag
        $draft['lokasi_pelapor_lat'] = $request->input('lokasi_pelapor_lat');
        $draft['lokasi_pelapor_lng'] = $request->input('lokasi_pelapor_lng');
        $draft['lokasi_pelapor_akurasi'] = $request->input('lokasi_pelapor_akurasi');
    
        try {
            $usulan = $this->usulan->buatDariWarga($draft, $request->user());
        } catch (\Throwable $e) {
            \Log::error('Gagal simpan usulan', [
                'user_id' => $request->user()?->id,
                'error' => $e->getMessage(),
                'draft' => $draft,
            ]);
    
            return redirect()->route('warga.usulan.input')
                ->withErrors(['submit' => 'Gagal menyimpan usulan: ' . $e->getMessage()]);
        }
    
        session()->forget(['usulan_draft', 'usulan_final']);
    
        return redirect()->route('warga.usulan.sukses', ['kode' => $usulan->kode_unik_warga]);
    }
    
    /**
     * Halaman sukses.
     */
    public function sukses(string $kode)
    {
        $usulan = \App\Models\Usulan::where('kode_unik_warga', $kode)->first();

        if (! $usulan) {
            return redirect()->route('warga.beranda');
        }

        return view('warga.usulan.sukses', ['usulan' => $usulan]);
    }

    public function apiRekomendasi(Request $request)
    {
        $request->validate([
            'text' => 'required|string|min:10',
        ]);

        try {
            // 1. Dapatkan tahun kamus aktif
            $tahunKamus = \App\Models\KonfigurasiSiklus::first()?->tahun_siklus 
                ?? \App\Models\Usulan::max('tahun_siklus') 
                ?? (int) now()->format('Y');

            // 2. Panggil AI Matching (Ambil Top 3)
            $aiSvc = app(\App\Services\AiMatchingService::class);
            $rekomendasi = $aiSvc->cariTopN($request->text, $tahunKamus, 3);

            // 3. Format Data untuk Frontend
            $results = [];
            $kewenanganSvc = app(\App\Services\KewenanganService::class);

            foreach ($rekomendasi as $item) {
                // Dapatkan info kewenangan (Kelurahan/Kecamatan/SKPD)
                $analisisKewenangan = $kewenanganSvc->analisis($item);
                $kewenanganLabel = is_array($analisisKewenangan) 
                    ? ($analisisKewenangan['kewenangan']->value ?? $analisisKewenangan['kewenangan'] ?? '—') 
                    : '—';

                $results[] = [
                    'id' => $item->id,
                    'nama_item' => $item->nama_item ?? $item->nama ?? 'Item Tanpa Nama',
                    'kategori' => $item->kategori?->nama_kategori ?? 'Umum',
                    'kewenangan' => str_replace('_', ' ', $kewenanganLabel),
                ];
            }

            return response()->json($results);

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('API AI Error: ' . $e->getMessage());
            return response()->json([], 500);
        }
    }
}