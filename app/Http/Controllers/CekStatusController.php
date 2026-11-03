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
    public function form(Request $request)
    {
        // Prefill dari query string (jika ada ?kode=...)
        $kode = $request->query('kode', '');

        return view('warga.cek-status.form', [
            'kode' => strtoupper($kode),
        ]);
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
                ->withErrors(['kode' => 'Kode tidak ditemukan. Periksa kembali atau hubungi kelurahan.'])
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