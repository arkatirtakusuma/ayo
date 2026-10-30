<?php

namespace App\Http\Controllers;

use App\Models\PertanyaanProgres;
use App\Models\Usulan;
use App\Services\KodeUnikWargaService;
use App\Services\NotifikasiService;
use App\Services\SlaService;
use Illuminate\Http\Request;

class CekStatusController extends Controller
{
    public function __construct(
        private KodeUnikWargaService $kodeSvc,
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

        // Cari berdasarkan kode_ayo baru ATAU kode_unik_warga lama
        $usulan = Usulan::where('kode_ayo', $kode)
            ->orWhere('kode_unik_warga', $kode)
            ->first();

        if (! $usulan) {
            return redirect()->route('cek-status.form')
                ->withErrors(['kode' => 'Kode tidak ditemukan.']);
        }

        // Sisa waktu SLA
        $sisaWaktu = $this->sla->sisaWaktu($usulan->sla_deadline);

        // Riwayat status (timeline)
        $riwayat = $usulan->riwayatStatus()->orderBy('waktu')->get();

        // Pertanyaan progres yang sudah ada
        $pertanyaan = $usulan->pertanyaanProgres()->orderByDesc('diajukan_pada')->get();

        // Cek apakah user login dan ini usulannya
        $user = auth()->user();
        $bolehTanya = $user && $usulan->id_warga === $user->id;

        return view('warga.cek-status.detail', [
            'usulan' => $usulan,
            'sisaWaktu' => $sisaWaktu,
            'riwayat' => $riwayat,
            'pertanyaan' => $pertanyaan,
            'bolehTanya' => $bolehTanya,
            'sudahLogin' => (bool) $user,
        ]);
    }

    /**
     * Submit pertanyaan progres.
     */
    public function tanya(Request $request, string $kode)
    {
        $kode = strtoupper(trim($kode));

        // Cari langsung ke database tanpa KodeUnikWargaService
        $usulan = Usulan::where('kode_ayo', $kode)
            ->orWhere('kode_unik_warga', $kode)
            ->first();

        if (! $usulan) {
            return redirect()->route('cek-status.form')
                ->withErrors(['kode' => 'Kode tidak ditemukan.']);
        }

        $user = auth()->user();

        // Validasi input
        if ($user && $usulan->id_warga === $user->id) {
            // Warga pemilik usulan — hanya butuh pertanyaan
            $validated = $request->validate([
                'pertanyaan' => 'required|string|min:5|max:500',
            ]);
            $idUser = $user->id;
            $nama = null;
            $noHp = null;
        } else {
            // Anonim atau bukan pemilik — butuh nama + HP
            $validated = $request->validate([
                'pertanyaan' => 'required|string|min:5|max:500',
                'nama_penanya' => 'required|string|max:100',
                'no_hp_penanya' => 'required|string|max:20',
            ]);
            $idUser = null;
            $nama = $validated['nama_penanya'];
            $noHp = $validated['no_hp_penanya'];
        }

        // Rate limit: 1x per 3 hari per usulan
        $sudahTanya = PertanyaanProgres::where('id_usulan', $usulan->id)
            ->where('diajukan_pada', '>', now()->subDays(3))
            ->exists();

        if ($sudahTanya) {
            return back()->withErrors([
                'pertanyaan' => 'Anda sudah mengirim pertanyaan dalam 3 hari terakhir. '
                    . 'Mohon tunggu sebelum mengirim pertanyaan baru.',
            ]);
        }

        // Simpan
        PertanyaanProgres::create([
            'id_usulan' => $usulan->id,
            'id_user' => $idUser,
            'nama_penanya' => $nama,
            'no_hp_penanya' => $noHp,
            'pertanyaan' => $validated['pertanyaan'],
            'diajukan_pada' => now(),
        ]);

        // Notifikasi ke pemegang SLA
        try {
            $this->notif->kirimKePemegangSla(
                \App\Enums\JenisNotifikasi::PERTANYAAN_PROGRES,
                $usulan,
                [
                    'kode_ayo' => $usulan->kode_ayo,
                    'pertanyaan' => $validated['pertanyaan'],
                ],
            );
        } catch (\Throwable $e) {
            \Log::warning('Gagal kirim notifikasi pertanyaan', [
                'error' => $e->getMessage(),
            ]);
        }

        return back()->with('sukses', 'Pertanyaan Anda telah dikirim ke petugas.');
    }
}