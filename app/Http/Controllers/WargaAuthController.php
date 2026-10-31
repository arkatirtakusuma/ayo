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

    public function formDaftar()
    {
        if (Auth::check()) return redirect()->route('warga.beranda');

        // Pastikan diakses dari subdomain tenant
        if (!app()->bound('tenant')) {
            abort(404, 'Silakan akses halaman pendaftaran melalui subdomain Pemda Anda (contoh: pemda.ayo.test).');
        }

        return view('auth.warga-daftar');
    }

    public function prosesDaftar(Request $request)
    {
        if (!app()->bound('tenant')) {
            return back()->withErrors(['error' => 'Sesi Pemda tidak valid.']);
        }

        $tenantId = app('tenant')->id;
        
        $validated = $request->validate([
            'nik' => 'required|string|size:16|unique:users,nik',
            'name' => 'required|string|max:150',
            'alamat' => 'required|string|max:255',
            'no_hp' => 'required|string|max:20|unique:users,no_hp',
            'password' => 'required|string|min:6',
            // Validasi id_wilayah harus milik tenant ini
            'id_wilayah' => [
                'required',
                \Illuminate\Validation\Rule::exists('wilayah', 'id')->where(function ($query) use ($tenantId) {
                    return $query->where('tenant_id', $tenantId)->where('level', 'KELURAHAN');
                }),
            ],
            'rt' => 'required|string|max:5',
            'rw' => 'required|string|max:5',
        ]);

        try {
            // 1. Buat User (belum terverifikasi)
            $user = \App\Models\User::create([
                'tenant_id' => $tenantId, // <-- Gunakan ID Tenant dari subdomain
                'nik' => $validated['nik'],
                'name' => $validated['name'],
                'alamat' => $validated['alamat'],
                'no_hp' => $validated['no_hp'],
                'password' => bcrypt($validated['password']),
                'id_wilayah' => $validated['id_wilayah'],
                'rt' => $validated['rt'],
                'rw' => $validated['rw'],
                'aktif' => false, 
                'role' => \App\Enums\Role::WARGA,
            ]);

            // 2. Kirim OTP ke No HP
            $hasil = $this->otp->kirim($user->no_hp, 'HP', PurposeOtp::LOGIN_HP);

            if (! $hasil['success']) {
                return back()->withErrors(['no_hp' => $hasil['message']])->withInput();
            }

            // 3. Simpan session untuk verifikasi OTP
            session([
                'otp_identifier' => $user->no_hp,
                'otp_channel' => 'HP',
                'otp_nama' => $user->name,
                'otp_user_id' => $user->id, // Simpan ID agar bisa di-update nanti
                'otp_expires_at' => $hasil['expires_at'],
            ]);

            return redirect()->route('warga.verifikasi')
                ->with('sukses', 'Pendaftaran berhasil. Silakan cek WA/SMS untuk kode OTP.');

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Registrasi Error: ' . $e->getMessage());
            return back()->withErrors(['nik' => 'Terjadi kesalahan sistem: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Kirim OTP ke NIK atau HP.
     */
    public function kirimOtp(Request $request)
    {
        $validated = $request->validate([
            'metode' => 'required|in:NIK,HP',
            'identifier' => 'required|string|max:20',
            'password' => 'required|string', // <-- Tambahkan validasi password
        ]);

        $channel = $validated['metode'];
        $identifier = trim($validated['identifier']);
        $kolom = $channel === 'NIK' ? 'nik' : 'no_hp';

        // 1. Cari User berdasarkan NIK/HP di tenant yang sedang aktif
        $tenantId = app()->bound('tenant') ? app('tenant')->id : 1;
        $user = \App\Models\User::withoutGlobalScopes()
            ->where($kolom, $identifier)
            ->where('tenant_id', $tenantId)
            ->first();

        // 2. Jika user tidak ada atau password salah
        if (!$user || !\Illuminate\Support\Facades\Hash::check($validated['password'], $user->password)) {
            return back()->withErrors(['identifier' => 'Kredensial tidak valid. Periksa NIK/HP dan Password Anda.'])->withInput();
        }

        // 3. Jika user dinonaktifkan
        if (!$user->aktif) {
            return back()->withErrors(['identifier' => 'Akun Anda belum diverifikasi atau dinonaktifkan.'])->withInput();
        }

        // 4. Lanjut kirim OTP
        $purpose = $channel === 'NIK' ? \App\Enums\PurposeOtp::LOGIN_NIK : \App\Enums\PurposeOtp::LOGIN_HP;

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
            'otp_expires_at' => $hasil['expires_at'],
        ]);

        return redirect()->route('warga.verifikasi')
            ->with('sukses', 'Password benar. Kode OTP telah dikirim ke ' . $this->mask($identifier) . '.');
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
        $request->validate(['kode' => 'required|digits:6']);

        $identifier = session('otp_identifier');
        $channel = session('otp_channel');
        $nama = session('otp_nama');
        $userId = session('otp_user_id'); // ID dari proses pendaftaran

        if (! $identifier || ! $channel) {
            return redirect()->route('warga.masuk')
                ->withErrors(['identifier' => 'Sesi OTP berakhir. Silakan mulai dari awal.']);
        }

        // --- 1. AKTIFKAN USER TERLEBIH DAHULU (Karena ini alur pendaftaran) ---
        if ($userId) {
            $userToActivate = \App\Models\User::withoutGlobalScopes()->find($userId);
            if ($userToActivate) {
                $userToActivate->update([
                    'aktif' => true,
                    // Gunakan Enum yang sesuai, jika OTP_HP error, gunakan cases()[0]->value
                    'verifikasi_identitas' => \App\Enums\MetodeVerifikasi::cases()[0]->value 
                ]);
            }
        }

        // --- 2. BARU LAKUKAN LOGIN ---
        $hasil = $channel === 'NIK'
            ? $this->auth->loginWargaNIK($identifier, $request->kode, $nama)
            : $this->auth->loginWargaHP($identifier, $request->kode, $nama);

        if (! $hasil['success']) {
            return back()->withErrors(['kode' => $hasil['message']]);
        }

        // Bersihkan session OTP
        session()->forget(['otp_identifier', 'otp_channel', 'otp_nama', 'otp_expires_at', 'otp_user_id']);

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