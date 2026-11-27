<?php

namespace App\Services;

use App\Enums\PurposeOtp;
use App\Enums\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        private KodeOtpService $otp,
    ) {}

    // ============================================================
    // LOGIN OPERATOR
    // ============================================================

    public function loginOperator(string $email, string $password, bool $remember = false): User
    {
        $user = User::withoutGlobalScopes()->where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }

        if (! $user->aktif) {
            throw ValidationException::withMessages(['email' => 'Akun Anda tidak aktif. Hubungi administrator.']);
        }

        if (! $user->role->isOperator()) {
            throw ValidationException::withMessages(['email' => 'Akun ini bukan akun operator.']);
        }

        $this->assertUserBelongsToCurrentTenant($user);
        $this->lakukanLogin($user, $remember);
        return $user;
    }

    // ============================================================
    // LOGIN WARGA VIA NIK (FIX: $nama nullable)
    // ============================================================

    /**
     * Login warga dengan NIK + kode OTP.
     *
     * $nama opsional:
     * - Kalau diisi → verifikasi bahwa NIK + nama match di DB (extra check)
     * - Kalau null → cukup NIK + OTP. OTP adalah faktor keamanan utama.
     *
     * Untuk REGISTER (buat akun baru), pakai WargaAuthController@prosesDaftar
     * yang memang wajib nama.
     */
    public function loginWargaNIK(string $nik, string $kodeOtp, ?string $nama = null): User
    {
        $nik = trim($nik);

        $this->verifikasiOtp($nik, $kodeOtp, PurposeOtp::LOGIN_NIK);

        // FIX: filter nama hanya kalau $nama diisi
        $query = User::withoutGlobalScopes()->where('nik', $nik);
        if (! empty($nama)) {
            $query->where('name', trim($nama));
        }
        $user = $query->first();

        if (! $user) {
            throw ValidationException::withMessages(['nik' => 'Data warga tidak ditemukan.']);
        }

        if (! $user->aktif) {
            throw ValidationException::withMessages(['nik' => 'Akun Anda tidak aktif.']);
        }

        $this->assertUserBelongsToCurrentTenant($user);
        $this->lakukanLogin($user, false);
        return $user;
    }

    // ============================================================
    // LOGIN WARGA VIA HP (FIX: $nama nullable)
    // ============================================================

    /**
     * Login warga dengan No HP + OTP. $nama opsional (sama seperti NIK).
     */
    public function loginWargaHP(string $noHp, string $kodeOtp, ?string $nama = null): User
    {
        $noHp = $this->normalisasiHp($noHp);

        $this->verifikasiOtp($noHp, $kodeOtp, PurposeOtp::LOGIN_HP);

        $query = User::withoutGlobalScopes()->where('no_hp', $noHp);
        if (! empty($nama)) {
            $query->where('name', trim($nama));
        }
        $user = $query->first();

        if (! $user) {
            throw ValidationException::withMessages(['no_hp' => 'Data warga tidak ditemukan.']);
        }

        if (! $user->aktif) {
            throw ValidationException::withMessages(['no_hp' => 'Akun Anda tidak aktif.']);
        }

        $this->assertUserBelongsToCurrentTenant($user);
        $this->lakukanLogin($user, false);
        return $user;
    }

    // ============================================================
    // LOGIN WARGA VIA EMAIL (BARU)
    // ============================================================

    /**
     * Login warga dengan Email + OTP.
     * $nama opsional (sama seperti NIK & HP).
     */
    public function loginWargaEmail(string $email, string $kodeOtp, ?string $nama = null): User
    {
        $email = trim(strtolower($email));

        $this->verifikasiOtp($email, $kodeOtp, PurposeOtp::LOGIN_EMAIL);

        $query = User::withoutGlobalScopes()->where('email', $email);
        if (! empty($nama)) {
            $query->where('name', trim($nama));
        }
        $user = $query->first();

        if (! $user) {
            throw ValidationException::withMessages(['email' => 'Data warga tidak ditemukan.']);
        }

        if (! $user->aktif) {
            throw ValidationException::withMessages(['email' => 'Akun Anda tidak aktif.']);
        }

        $this->assertUserBelongsToCurrentTenant($user);
        $this->lakukanLogin($user, false);
        return $user;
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
    // HELPER: VALIDASI TENANT (Phase 4.7)
    // ============================================================

    private function assertUserBelongsToCurrentTenant(User $user): void
    {
        // ADMIN bypass
        if ($user->role === Role::ADMIN) {
            return;
        }

        $tenant = app()->bound('tenant') ? app('tenant') : null;

        if (! $tenant) {
            \Log::warning('Login non-ADMIN ditolak: tidak ada tenant aktif', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'user_role' => $user->role->value,
                'host' => request()->getHost(),
                'ip' => request()->ip(),
                'timestamp' => now()->toIso8601String(),
            ]);

            throw ValidationException::withMessages([
                'email' => 'Akun ini bukan akun SaaS Administrator. Silakan login melalui subdomain Pemda Anda.',
            ]);
        }

        if ((int) $user->tenant_id !== (int) $tenant->id) {
            \Log::warning('Login cross-tenant DITOLAK', [
                'attempted_email' => $user->email,
                'user_role' => $user->role->value,
                'user_tenant_id' => $user->tenant_id,
                'subdomain_tenant_id' => $tenant->id,
                'subdomain_tenant_kode' => $tenant->kode_tenant,
                'host' => request()->getHost(),
                'ip' => request()->ip(),
                'timestamp' => now()->toIso8601String(),
            ]);

            throw ValidationException::withMessages([
                'email' => 'Akun ini terdaftar di Pemda lain. Silakan login melalui subdomain yang sesuai.',
            ]);
        }
    }

    // ============================================================
    // HELPER PRIVAT
    // ============================================================

    private function lakukanLogin(User $user, bool $remember = false): void
    {
        if ($user->tenant_id) {
            $tenant = Tenant::withoutGlobalScopes()->find($user->tenant_id);
            if ($tenant) {
                app()->instance('tenant', $tenant);
            }
        }

        Auth::login($user, $remember);

        if (request()->hasSession()) {
            request()->session()->regenerate();
        }
    }

    private function verifikasiOtp(string $identifier, string $kodeOtp, PurposeOtp $purpose): void
    {
        $hasil = $this->otp->verifikasi($identifier, $kodeOtp, $purpose);

        // FIX: Sebelumnya return value diabaikan → OTP tidak pernah ditegakkan.
        // Sekarang throw ValidationException jika verifikasi gagal.
        // Saat OTP_BYPASS=true, $hasil['success'] selalu true (dilewati).
        if (! ($hasil['success'] ?? false)) {
            throw ValidationException::withMessages([
                'kode' => $hasil['message'] ?? 'Kode OTP tidak valid.',
            ]);
        }
    }

    private function normalisasiHp(string $noHp): string
    {
        $clean = preg_replace('/[^0-9]/', '', $noHp);
        if (str_starts_with($clean, '62')) {
            $clean = '0' . substr($clean, 2);
        }
        return $clean;
    }
}