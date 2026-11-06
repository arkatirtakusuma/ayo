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

    /**
     * Form input kode unik warga.
     */
    public function form()
    {
        $kecamatans = \App\Models\Wilayah::where('level', 'KECAMATAN')->orderBy('nama')->get();
        $kelurahans = \App\Models\Wilayah::where('level', 'KELURAHAN')->get(['id', 'nama', 'id_induk']);
        $kategoris = \App\Models\KategoriItem::where('aktif', true)->orderBy('nama_kategori')->get();
        
        // Tambahkan daftar tahun
        $tahunTersedia = \App\Models\Usulan::select('tahun_siklus')->distinct()->orderByDesc('tahun_siklus')->pluck('tahun_siklus');
        $tahunAktif = tahun_siklus_aktif();

        return view('warga.cek-status.form', compact('kecamatans', 'kelurahans', 'kategoris', 'tahunTersedia', 'tahunAktif'));
    }

    public function apiUsulan(Request $request)
    {
        $query = \App\Models\Usulan::query()
            // Tambahkan 'permasalahan' dan 'id_warga'
            ->select('id', 'kode_ayo', 'nama_item_snapshot', 'permasalahan', 'status', 'created_at', 'id_wilayah', 'id_kategori_item', 'tahun_siklus', 'id_warga')
            ->with([
                'wilayah:id,nama,id_induk', 
                'wilayah.induk:id,nama', 
                'kategoriItem:id,nama_kategori',
                'warga:id,name' // <--- TAMBAHKAN RELASI WARGA
            ])
            ->orderByDesc('created_at');

        // Filter Tahun
        if ($request->filled('tahun')) {
            $query->where('tahun_siklus', $request->tahun);
        }
        // Filter Kecamatan
        if ($request->filled('kecamatan')) {
            $query->whereHas('wilayah', fn($q) => $q->where('id_induk', $request->kecamatan));
        }
        // Filter Kelurahan
        if ($request->filled('kelurahan')) {
            $query->where('id_wilayah', $request->kelurahan);
        }
        // Filter Kategori
        if ($request->filled('kategori')) {
            $query->where('id_kategori_item', $request->kategori);
        }
        // Filter Pencarian Teks (Kode AYO atau Nama Item)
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

    /**
     * Cari usulan dari kode & redirect ke detail.
     */
    public function cari(Request $request)
    {
        $request->validate([
            'kode' => ['required', 'string'],
        ]);

        $kode = strtoupper(trim($request->input('kode')));

        // Cari berdasarkan kode_ayo baru ATAU kode_unik_warga lama
        $usulan = Usulan::where('kode_ayo', $kode)
            ->orWhere('kode_unik_warga', $kode)
            ->first();

        if (! $usulan) {
            return back()
                ->withErrors(['kode' => 'Kode tidak ditemukan. Periksa kembali atau hubungi ' . label_kelurahan_lower() . '.'])
                ->withInput();
        }

        // Redirect menggunakan kode_ayo
        return redirect()->route('cek-status.detail', ['kode' => $usulan->kode_ayo]);
    }

    /**
     * Halaman detail status usulan.
     */
    public function detail(string $kode)
    {
        $kode = strtoupper(trim($kode));

        $usulan = Usulan::where('kode_ayo', $kode)
            ->orWhere('kode_unik_warga', $kode)
            ->first();

        if (! $usulan) {
            return redirect()->route('cek-status.form')
                ->withErrors(['kode' => 'Kode tidak ditemukan.']);
        }

        $sisaWaktu = $this->sla->sisaWaktu($usulan->sla_deadline);
        $riwayat = $usulan->riwayatStatus()->orderBy('waktu')->get();
        $pertanyaan = $usulan->pertanyaanProgres()->orderByDesc('diajukan_pada')->get();

        // Cek Periode Perencanaan
        $konfigurasi = KonfigurasiSiklus::where('tahun_siklus', $usulan->tahun_siklus)->first();
        $periodeBuka = false;
        if ($konfigurasi) {
            $sekarang = now()->startOfDay();
            if ($sekarang->gte($konfigurasi->window_mulai) && $sekarang->lte($konfigurasi->window_akhir)) {
                $periodeBuka = true;
            }
        }

        $user = auth()->user();
        // Hanya boleh tanya jika: login, pemilik usulan, DAN periode sedang buka
        $bolehTanya = $user && $usulan->id_warga === $user->id && $periodeBuka;

        return view('warga.cek-status.detail', [
            'usulan' => $usulan,
            'sisaWaktu' => $sisaWaktu,
            'riwayat' => $riwayat,
            'pertanyaan' => $pertanyaan,
            'bolehTanya' => $bolehTanya,
            'periodeBuka' => $periodeBuka, // <-- Pass ke view
            'sudahLogin' => (bool) $user,
        ]);
    }

    /**
     * Submit pertanyaan progres.
     */
    public function tanya(Request $request, string $kode)
    {
        $kode = strtoupper(trim($kode));

        $usulan = Usulan::where('kode_ayo', $kode)
            ->orWhere('kode_unik_warga', $kode)
            ->first();

        if (! $usulan) {
            return redirect()->route('cek-status.form')
                ->withErrors(['kode' => 'Kode tidak ditemukan.']);
        }

        // Cek Periode Perencanaan (Backend Guard)
        $konfigurasi = KonfigurasiSiklus::where('tahun_siklus', $usulan->tahun_siklus)->first();
        $periodeBuka = false;
        if ($konfigurasi) {
            $sekarang = now()->startOfDay();
            if ($sekarang->gte($konfigurasi->window_mulai) && $sekarang->lte($konfigurasi->window_akhir)) {
                $periodeBuka = true;
            }
        }

        if (! $periodeBuka) {
            return back()->withErrors([
                'pertanyaan' => 'Masa konsultasi untuk siklus perencanaan tahun ' . $usulan->tahun_siklus . ' telah ditutup.',
            ]);
        }

        // ... (Sisa kode validasi dan simpan PertanyaanProgres tetap sama seperti sebelumnya) ...
        $user = auth()->user();

        if ($user && $usulan->id_warga === $user->id) {
            $validated = $request->validate([
                'pertanyaan' => 'required|string|min:5',
            ]);
            $idUser = $user->id;
            $nama = null;
            $noHp = null;
        } else {
            $validated = $request->validate([
                'pertanyaan' => 'required|string|min:5',
                'nama_penanya' => 'required|string|max:100',
                'no_hp_penanya' => 'required|string|max:20',
            ]);
            $idUser = null;
            $nama = $validated['nama_penanya'];
            $noHp = $validated['no_hp_penanya'];
        }

        PertanyaanProgres::create([
            'id_usulan' => $usulan->id,
            'id_user' => $idUser,
            'nama_penanya' => $nama,
            'no_hp_penanya' => $noHp,
            'pertanyaan' => $validated['pertanyaan'],
            'diajukan_pada' => now(),
        ]);

        // Notifikasi ke Operator Kelurahan
        try {
            $operatorKelurahan = \App\Models\User::where('role', \App\Enums\Role::OP_KELURAHAN)
                ->where('id_wilayah', $usulan->id_wilayah)
                ->where('aktif', true)
                ->get();

            foreach ($operatorKelurahan as $op) {
                \App\Models\Notifikasi::create([
                    'id_user' => $op->id,
                    'id_usulan' => $usulan->id,
                    'jenis' => 'PERTANYAAN_PROGRES',
                    'pesan' => "Warga bertanya mengenai usulan {$usulan->kode_ayo}: \"" . \Illuminate\Support\Str::limit($validated['pertanyaan'], 50) . "\"",
                    'url' => route('operator.kelurahan.detail', $usulan->id), // Arahkan ke detail operator
                    'kanal' => 'IN_APP',
                    'terkirim_pada' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            \Log::warning('Gagal kirim notifikasi pertanyaan', [
                'error' => $e->getMessage(),
            ]);
        }

        return back()->with('sukses', 'Pertanyaan Anda telah dikirim ke petugas.');
    }

    /**
     * Halaman publik: Tatakala / Jadwal Musrenbang.
     */
    public function jadwal()
    {
        $tahun = tahun_siklus_aktif();
        $konfigurasi = \App\Models\KonfigurasiSiklus::where('tahun_siklus', $tahun)->first();

        return view('warga.cek-status.jadwal', compact('konfigurasi', 'tahun'));
    }
}