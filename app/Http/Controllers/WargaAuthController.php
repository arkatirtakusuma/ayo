<?php

namespace App\Http\Controllers;

use App\Enums\PurposeOtp;
use App\Services\AuthService;
use App\Services\KodeOtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WargaAuthController extends Controller
{
    public function __construct(
        private KodeOtpService $otp,
        private AuthService $auth,
    ) {}

    /**
     * Halaman login warga (pilih NIK atau HP).
     */
    public function form()
    {
        if (Auth::check()) {
            return redirect()->route('warga.beranda');
        }

        return view('auth.warga-masuk');
    }

    /**
     * Kirim OTP ke NIK atau HP.
     */
    public function kirimOtp(Request $request)
    {
        $validated = $request->validate([
            'metode' => 'required|in:NIK,HP',
            'identifier' => 'required|string|max:20',
            'nama' => 'nullable|string|max:150',
        ]);

        $channel = $validated['metode'];
        $identifier = trim($validated['identifier']);

        $purpose = $channel === 'NIK'
            ? PurposeOtp::LOGIN_NIK
            : PurposeOtp::LOGIN_HP;

        try {
            $hasil = $this->otp->kirim($identifier, $channel, $purpose);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['identifier' => $e->getMessage()])->withInput();
        }

        if (! $hasil['success']) {
            return back()->withErrors(['identifier' => $hasil['message']])->withInput();
        }

        // Simpan konteks OTP di session
        session([
            'otp_identifier' => $identifier,
            'otp_channel' => $channel,
            'otp_nama' => $validated['nama'] ?? null,
            'otp_expires_at' => $hasil['expires_at'],
        ]);

        return redirect()->route('warga.verifikasi')
            ->with('sukses', 'Kode OTP telah dikirim ke ' . $this->mask($identifier) . '.');
    }

    /**
     * Halaman verifikasi OTP.
     */
    public function formVerifikasi()
    {
        if (! session('otp_identifier')) {
            return redirect()->route('warga.masuk')
                ->withErrors(['identifier' => 'Sesi OTP tidak ditemukan. Silakan mulai dari awal.']);
        }

        return view('auth.warga-verifikasi', [
            'identifier' => $this->mask(session('otp_identifier')),
            'channel' => session('otp_channel'),
        ]);
    }

    /**
     * Verifikasi OTP dan login.
     */
    public function verifikasi(Request $request)
    {
        $request->validate([
            'kode' => 'required|digits:6',
        ]);

        $identifier = session('otp_identifier');
        $channel = session('otp_channel');
        $nama = session('otp_nama');

        if (! $identifier || ! $channel) {
            return redirect()->route('warga.masuk')
                ->withErrors(['identifier' => 'Sesi OTP berakhir. Silakan mulai dari awal.']);
        }

        $hasil = $channel === 'NIK'
            ? $this->auth->loginWargaNIK($identifier, $request->kode, $nama)
            : $this->auth->loginWargaHP($identifier, $request->kode, $nama);

        if (! $hasil['success']) {
            return back()->withErrors(['kode' => $hasil['message']]);
        }

        // Bersihkan session OTP
        session()->forget(['otp_identifier', 'otp_channel', 'otp_nama', 'otp_expires_at']);

        return redirect()->route('warga.beranda')
            ->with('sukses', 'Selamat datang, ' . ($hasil['user']->name ?? 'Warga') . '!');
    }

    /**
     * Kirim ulang OTP (dari halaman verifikasi).
     */
    public function kirimUlang()
    {
        $identifier = session('otp_identifier');
        $channel = session('otp_channel');

        if (! $identifier || ! $channel) {
            return redirect()->route('warga.masuk');
        }

        $purpose = $channel === 'NIK' ? PurposeOtp::LOGIN_NIK : PurposeOtp::LOGIN_HP;

        try {
            $hasil = $this->otp->kirim($identifier, $channel, $purpose);
        } catch (\Throwable $e) {
            return back()->withErrors(['kode' => $e->getMessage()]);
        }

        if (! $hasil['success']) {
            return back()->withErrors(['kode' => $hasil['message']]);
        }

        session(['otp_expires_at' => $hasil['expires_at']]);

        return back()->with('sukses', 'Kode OTP baru telah dikirim.');
    }

    /**
     * Logout.
     */
    public function keluar(Request $request)
    {
        $this->auth->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('warga.masuk');
    }

    private function mask(string $identifier): string
    {
        if (strlen($identifier) <= 6) {
            return '***';
        }

        return substr($identifier, 0, 4) . str_repeat('*', max(0, strlen($identifier) - 6)) . substr($identifier, -2);
    }
}