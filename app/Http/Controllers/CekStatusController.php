<?php

namespace App\Http\Controllers;

use App\Models\KonfigurasiSiklus;
use App\Models\PertanyaanProgres;
use App\Models\Usulan;
use App\Services\NotifikasiService;
use App\Services\SlaService;
use Illuminate\Http\Request;

class CekStatusController extends Controller
{
    public function __construct(
        private SlaService $sla,
        private NotifikasiService $notif,
    ) {}

    public function form()
    {
        $kecamatans = \App\Models\Wilayah::where('level', 'KECAMATAN')->orderBy('nama')->get();
        $kelurahans = \App\Models\Wilayah::where('level', 'KELURAHAN')->get(['id', 'nama', 'id_induk']);
        $kategoris = \App\Models\KategoriItem::where('aktif', true)->orderBy('nama_kategori')->get();
        
        $tahunTersedia = \App\Models\Usulan::select('tahun_siklus')->distinct()->orderByDesc('tahun_siklus')->pluck('tahun_siklus');
        $tahunAktif = tahun_siklus_aktif();

        return view('warga.cek-status.form', compact('kecamatans', 'kelurahans', 'kategoris', 'tahunTersedia', 'tahunAktif'));
    }

    public function apiUsulan(Request $request)
    {
        $query = \App\Models\Usulan::query()
            ->select('id', 'kode_ayo', 'nama_item_snapshot', 'permasalahan', 'status', 'created_at', 'id_wilayah', 'id_kategori_item', 'tahun_siklus', 'id_warga')
            ->with([
                'wilayah:id,nama,id_induk', 
                'wilayah.induk:id,nama', 
                'kategoriItem:id,nama_kategori',
                'warga:id,name',
                'rekapKota' // ✅ TAMBAHKAN INI AGAR DATA REKAP TERKIRIM KE JS
            ])
            ->orderByDesc('created_at');

        if ($request->filled('tahun')) $query->where('tahun_siklus', $request->tahun);
        if ($request->filled('kecamatan')) $query->whereHas('wilayah', fn($q) => $q->where('id_induk', $request->kecamatan));
        if ($request->filled('kelurahan')) $query->where('id_wilayah', $request->kelurahan);
        if ($request->filled('kategori')) $query->where('id_kategori_item', $request->kategori);
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function($sub) use ($q) {
                $sub->where('kode_ayo', 'ilike', "%{$q}%")
                    ->orWhere('nama_item_snapshot', 'ilike', "%{$q}%");
            });
        }

        $usulan = $query->paginate(10);

        return response()->json($usulan);
    }

    public function cari(Request $request)
    {
        // 1. Validasi input
        $request->validate([
            'kode_ayo' => 'required|string'
        ]);

        // 2. Bersihkan input (jadikan huruf besar & hapus spasi di ujung)
        $kode = strtoupper(trim($request->kode_ayo));

        // 3. Cari usulan berdasarkan kode_ayo
        $query = \App\Models\Usulan::where('kode_ayo', $kode);

        // Pastikan usulan yang dicari hanya milik tenant yang sedang aktif (jika ada)
        if (app()->bound('tenant')) {
            $query->where('tenant_id', app('tenant')->id);
        }

        $usulan = $query->first();

        // 4. Jika kode TIDAK ditemukan, kembalikan ke form dengan pesan error
        if (!$usulan) {
            return back()->withErrors([
                'kode_ayo' => 'Kode AYO tidak ditemukan. Pastikan kode yang Anda masukkan sudah benar.'
            ])->withInput();
        }

        // 5. Jika kode DITEMUKAN, arahkan ke halaman detail
        return redirect()->route('cek-status.detail', $usulan->kode_ayo);
    }

    public function detail(string $kode)
    {
        $kode = strtoupper(trim($kode));

        $usulan = Usulan::with('rekapKota')
            ->where('kode_ayo', $kode)
            ->orWhere('kode_unik_warga', $kode)
            ->first();

        if (! $usulan) {
            return redirect()->route('cek-status.form')
                ->withErrors(['kode' => 'Kode tidak ditemukan.']);
        }

        // ✅ Ambil WKT Koordinat
        $lokasiWkt = \Illuminate\Support\Facades\DB::table('usulan')
            ->where('id', $usulan->id)
            ->select(\Illuminate\Support\Facades\DB::raw('COALESCE(ST_AsText(lokasi_pekerjaan), ST_AsText(lokasi_pelapor)) as wkt'))
            ->value('wkt');

        // ✅ TAMBAHAN BARU: URL GeoJSON (Tanpa Hardcode)
        $kodeTenant = strtolower(app()->bound('tenant') ? app('tenant')->kode_tenant : 'yog');
        $urlGeoKampung = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kampung.geojson']);
        $urlGeoKelurahan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kelurahan.geojson']);
        $urlGeoKecamatan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kecamatan.geojson']);

        $sisaWaktu = $this->sla->sisaWaktu($usulan->sla_deadline);
        $riwayat = $usulan->riwayatStatus()->orderBy('waktu')->get();
        $pertanyaan = $usulan->pertanyaanProgres()->orderByDesc('diajukan_pada')->get();

        $konfigurasi = KonfigurasiSiklus::where('tahun_siklus', $usulan->tahun_siklus)->first();
        $periodeBuka = false;
        if ($konfigurasi) {
            $sekarang = now()->startOfDay();
            if ($sekarang->gte($konfigurasi->window_mulai) && $sekarang->lte($konfigurasi->window_akhir)) {
                $periodeBuka = true;
            }
        }

        $user = auth()->user();
        $bolehTanya = $user && $usulan->id_warga === $user->id && $periodeBuka;

        return view('warga.cek-status.detail', [
            'usulan' => $usulan,
            'sisaWaktu' => $sisaWaktu,
            'riwayat' => $riwayat,
            'pertanyaan' => $pertanyaan,
            'bolehTanya' => $bolehTanya,
            'periodeBuka' => $periodeBuka,
            'sudahLogin' => (bool) $user,
            'lokasiWkt' => $lokasiWkt, 
            'urlGeoKampung' => $urlGeoKampung,     // ✅ Tambahan
            'urlGeoKelurahan' => $urlGeoKelurahan, // ✅ Tambahan
            'urlGeoKecamatan' => $urlGeoKecamatan, // ✅ Tambahan
        ]);
    }

    /**
     * Kirim pertanyaan progres (konsultasi) untuk usulan tertentu.
     * HANYA untuk warga yang sudah login.
     */
    public function tanya(Request $request, $kode)
    {
        // ==========================================
        // 1. GUARD: Cek Login
        // ==========================================
        if (!auth()->check()) {
            return back()->with('error', 'Anda harus masuk ke akun Anda untuk mengirim pertanyaan.');
        }

        // ==========================================
        // 2. Cari Usulan
        // ==========================================
        $query = Usulan::where('kode_ayo', $kode);
        
        // Pastikan hanya usulan dari tenant yang aktif
        if (app()->bound('tenant')) {
            $query->where('tenant_id', app('tenant')->id);
        }
        
        $usulan = $query->first();

        if (!$usulan) {
            return back()->with('error', 'Usulan tidak ditemukan. Pastikan Kode AYO valid.');
        }

        // ==========================================
        // 3. GUARD: Cek Periode Siklus
        // ==========================================
        $periodeBuka = false;
        $konfigurasi = \App\Models\KonfigurasiSiklus::where('tahun_siklus', $usulan->tahun_siklus)->first();
        
        if ($konfigurasi && $konfigurasi->window_mulai && $konfigurasi->window_akhir) {
            $periodeBuka = now()->between($konfigurasi->window_mulai, $konfigurasi->window_akhir);
        }

        if (!$periodeBuka) {
            return back()->with('error', 'Periode konsultasi untuk usulan ini sudah ditutup.');
        }

        // ==========================================
        // 4. Validasi Input
        // ==========================================
        $request->validate([
            'pertanyaan' => 'required|string|min:5',
        ], [
            'pertanyaan.required' => 'Pertanyaan tidak boleh kosong.',
            'pertanyaan.min' => 'Pertanyaan minimal 5 karakter.',
        ]);

        // ==========================================
        // 5. Sanitasi HTML dari Quill Editor
        // ==========================================
        $pertanyaanMentah = $request->pertanyaan;
        
        // Izinkan tag HTML dasar (bold, italic, list, paragraf)
        $pertanyaanBersih = strip_tags($pertanyaanMentah, '<p><br><strong><b><em><i><u><ul><ol><li>');
        
        // Jika setelah dibersihkan isinya kosong (hanya tag), tolak
        if (trim(strip_tags($pertanyaanBersih)) === '') {
            return back()->with('error', 'Pertanyaan tidak boleh hanya berisi format kosong.');
        }

        // ==========================================
        // 6. Simpan Pertanyaan
        // ==========================================
        try {
            $pertanyaan = \App\Models\PertanyaanProgres::create([
                'id_usulan'      => $usulan->id,
                'id_user'        => auth()->id(),
                'nama_penanya'   => auth()->user()->name,
                'no_hp_penanya'  => auth()->user()->no_hp,
                'pertanyaan'     => $pertanyaanBersih,
                'diajukan_pada'  => now(),
            ]);

            // ==========================================
            // 7. Kirim Notifikasi ke Operator Kelurahan
            // ==========================================
            try {
                $operatorKelurahan = \App\Models\User::where('role', \App\Enums\Role::OP_KELURAHAN)
                    ->where('id_wilayah', $usulan->id_wilayah)
                    ->where('aktif', true)
                    ->first();

                if ($operatorKelurahan) {
                    app(\App\Services\NotifikasiService::class)->kirim(
                        jenis: \App\Enums\JenisNotifikasi::PERTANYAAN_PROGRES,
                        user: $operatorKelurahan,
                        usulan: $usulan,
                        data: [
                            'kode_ayo'      => $usulan->kode_ayo,
                            'nama_warga'    => auth()->user()->name,
                            'judul_usulan'  => \Illuminate\Support\Str::limit(strip_tags($usulan->permasalahan), 60),
                            'isi_pertanyaan'=> \Illuminate\Support\Str::limit(strip_tags($pertanyaanBersih), 100),
                        ],
                        url: route('operator.kelurahan.detail', $usulan->id) // ✅ TAMBAHKAN INI
                    );
                }
            } catch (\Throwable $e) {
                // Jika notifikasi gagal, jangan gagalkan seluruh proses
                \Illuminate\Support\Facades\Log::warning('Gagal kirim notifikasi pertanyaan: ' . $e->getMessage());
            }

            return back()->with('sukses', 'Pertanyaan Anda berhasil dikirim. Operator akan segera merespons di halaman ini.');

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal simpan pertanyaan: ' . $e->getMessage());
            return back()->with('error', 'Terjadi kesalahan sistem. Silakan coba lagi.');
        }
    }

    public function jadwal()
    {
        $tahun = tahun_siklus_aktif();
        $konfigurasi = \App\Models\KonfigurasiSiklus::where('tahun_siklus', $tahun)->first();

        return view('warga.cek-status.jadwal', compact('konfigurasi', 'tahun'));
    }
}