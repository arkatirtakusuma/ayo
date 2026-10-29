<?php

namespace App\Services;

use App\Enums\MetodeVerifikasi;
use App\Enums\PurposeOtp;
use App\Enums\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public function __construct(
        private KodeOtpService $otp,
    ) {}

    // ============================================================
    // LOGIN WARGA VIA NIK
    // ============================================================

    /**
     * Login warga dengan NIK + kode OTP.
     * Jika user belum ada, otomatis dibuatkan.
     */
    public function loginWargaNIK(
        string $nik,
        string $kodeOtp,
        ?string $nama = null,
    ): array {
        $nik = trim($nik);

        if (! preg_match('/^\d{16}$/', $nik)) {
            return ['success' => false, 'message' => 'NIK harus 16 digit angka.'];
        }

        // Verifikasi OTP
        $hasilOtp = $this->otp->verifikasi($nik, $kodeOtp, PurposeOtp::LOGIN_NIK);
        if (! $hasilOtp['success']) {
            return $hasilOtp;
        }

        // Cari atau buat user
        $user = $this->cariAtauBuatUserWarga(
            identifier: $nik,
            channel: 'NIK',
            nama: $nama,
        );

        if (! $user['success']) {
            return $user;
        }

        return $this->lakukanLogin($user['user']);
    }

    // ============================================================
    // LOGIN WARGA VIA NOMOR HP
    // ============================================================

    /**
     * Login warga dengan nomor HP + kode OTP.
     * Jika user belum ada, otomatis dibuatkan.
     */
    public function loginWargaHP(
        string $noHp,
        string $kodeOtp,
        ?string $nama = null,
    ): array {
        $noHp = $this->normalisasiHp($noHp);

        if (strlen($noHp) < 10 || strlen($noHp) > 15) {
            return ['success' => false, 'message' => 'Nomor HP tidak valid.'];
        }

        // Verifikasi OTP
        $hasilOtp = $this->otp->verifikasi($noHp, $kodeOtp, PurposeOtp::LOGIN_HP);
        if (! $hasilOtp['success']) {
            return $hasilOtp;
        }

        // Cari atau buat user
        $user = $this->cariAtauBuatUserWarga(
            identifier: $noHp,
            channel: 'HP',
            nama: $nama,
        );

        if (! $user['success']) {
            return $user;
        }

        return $this->lakukanLogin($user['user']);
    }

    // ============================================================
    // LOGIN OPERATOR (EMAIL + PASSWORD)
    // ============================================================

    /**
     * Login operator dengan email + password.
     * Hanya untuk role operator (bukan warga).
     */
    public function loginOperator(
        string $email,
        string $password,
        bool $remember = false,
    ): array {
        $email = trim(strtolower($email));

        $user = User::withoutGlobalScopes()->where('email', $email)->first();

        if (! $user) {
            return [
                'success' => false,
                'message' => 'Email atau password salah.',
            ];
        }

        if (! $user->aktif) {
            return [
                'success' => false,
                'message' => 'Akun Anda dinonaktifkan. Hubungi administrator.',
            ];
        }

        if ($user->isWarga()) {
            return [
                'success' => false,
                'message' => 'Warga tidak dapat login dengan password. Gunakan NIK atau nomor HP.',
            ];
        }

        if (! Hash::check($password, $user->password)) {
            return [
                'success' => false,
                'message' => 'Email atau password salah.',
            ];
        }

        return $this->lakukanLogin($user, $remember);
    }

    // ============================================================
    // LOGOUT
    // ============================================================

    public function logout(): void
    {
        Auth::logout();

        if (request()->hasSession()) {
            request()->session()->invalidate();
            request()->session()->regenerateToken();
        }
    }

    // ============================================================
    // HELPER PRIVAT
    // ============================================================

    /**
     * Cari user warga berdasarkan identifier (NIK atau HP).
     * Jika belum ada, buat baru.
     */
    private function cariAtauBuatUserWarga(
        string $identifier,
        string $channel,
        ?string $nama,
    ): array {
        $kolom = $channel === 'NIK' ? 'nik' : 'no_hp';
    
        // KUNCI PERBAIKAN: Gunakan withoutGlobalScopes() agar bisa mencari lintas tenant
        $user = User::withoutGlobalScopes()->where($kolom, $identifier)->first();
    
        if ($user) {
            if (! $user->aktif) {
                return [
                    'success' => false,
                    'message' => 'Akun Anda dinonaktifkan. Hubungi administrator.',
                ];
            }
    
            // Update metode verifikasi jika sebelumnya BELUM
            $metodeBaru = $channel === 'NIK' ? MetodeVerifikasi::NIK : MetodeVerifikasi::OTP;
    
            if ($user->verifikasi_identitas !== $metodeBaru) {
                $user->forceFill(['verifikasi_identitas' => $metodeBaru])->save();
            }
    
            return ['success' => true, 'user' => $user];
        }
    
        // Buat user baru
        $tenant = app()->bound('tenant') ? app('tenant') : null;
        if (! $tenant) {
            return [
                'success' => false,
                'message' => 'Tenant tidak dikenali. Hubungi administrator.',
            ];
        }
    
        $dataBaru = [
            'tenant_id' => $tenant->id,
            'name' => $nama ?: ($channel === 'NIK' ? 'Warga' : 'Warga Anonim'),
            'role' => Role::WARGA->value,
            'verifikasi_identitas' => ($channel === 'NIK' ? MetodeVerifikasi::NIK : MetodeVerifikasi::OTP)->value,
            'aktif' => true,
            // email & password null — warga tidak login via password
        ];
    
        if ($channel === 'NIK') {
            $dataBaru['nik'] = $identifier;
        } else {
            $dataBaru['no_hp'] = $identifier;
        }
    
        try {
            $user = User::create($dataBaru);
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Gagal membuat akun. Coba lagi.',
            ];
        }
    
        return ['success' => true, 'user' => $user];
    }

    /**
     * Login user, regenerate session, return hasil.
     */
    private function lakukanLogin(User $user, bool $remember = false): array
    {
        Auth::login($user, $remember);

        // DAFTARKAN TENANT SETELAH LOGIN BERHASIL
        if ($user->tenant_id) {
            $tenant = \App\Models\Tenant::find($user->tenant_id);
            if ($tenant) {
                app()->instance('tenant', $tenant);
            }
        }

        return [
            'success' => true,
            'user' => $user,
        ];
    }

    /**
     * Normalisasi nomor HP ke format 08xxx.
     */
    private function normalisasiHp(string $noHp): string
    {
        $clean = preg_replace('/[^0-9]/', '', $noHp);

        // +62812... → 0812...
        if (str_starts_with($clean, '62')) {
            $clean = '0' . substr($clean, 2);
        }

        return $clean;
    }
}