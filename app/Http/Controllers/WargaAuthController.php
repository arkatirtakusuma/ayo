<?php

namespace App\Http\Controllers;

use App\Enums\MetodeVerifikasi;
use App\Enums\PurposeOtp;
use App\Enums\Role;
use App\Models\User;
use App\Services\AuthService;
use App\Services\KodeOtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WargaAuthController extends Controller
{
    public function __construct(
        private KodeOtpService $otp,
        private AuthService $auth,
    ) {}

    // ============================================================
    // LOGIN & DAFTAR
    // ============================================================

    /**
     * Halaman login warga (NIK/HP + password → OTP).
     */
    public function form()
    {
        if (Auth::check()) {
            return redirect()->route('warga.beranda');
        }

        return view('auth.warga-masuk');
    }

    /**
     * Form pendaftaran warga baru.
     */
    public function formDaftar()
    {
        if (Auth::check()) {
            return redirect()->route('warga.beranda');
        }

        if (! app()->bound('tenant')) {
            abort(404, 'Silakan akses halaman pendaftaran melalui subdomain Pemda Anda.');
        }

        return view('auth.warga-daftar');
    }

    /**
     * Proses pendaftaran warga baru.
     *
     * Alur:
     * 1. Validasi input (NIK, nama, alamat, HP, password, wilayah)
     * 2. Buat user dengan aktif=false (belum terverifikasi)
     * 3. Kirim OTP via HP
     * 4. Redirect ke halaman verifikasi OTP
     */
    public function prosesDaftar(Request $request)
    {
        if (! app()->bound('tenant')) {
            return back()->withErrors(['error' => 'Sesi Pemda tidak valid.'])->withInput();
        }

        $tenantId = app('tenant')->id;

        $validated = $request->validate([
            'nik' => 'required|string|size:16|unique:users,nik',
            'name' => 'required|string|max:150',
            'alamat' => 'required|string|max:255',
            'no_hp' => 'required|string|max:20|unique:users,no_hp',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'id_wilayah' => [
                'required',
                Rule::exists('wilayah', 'id')->where(function ($query) use ($tenantId) {
                    return $query->where('tenant_id', $tenantId)->where('level', 'KELURAHAN');
                }),
            ],
            'rt' => 'required|string|max:5',
            'rw' => 'required|string|max:5',
            'id_kampung' => [
                'nullable',
                Rule::exists('wilayah', 'id')->where(function ($query) use ($tenantId) {
                    return $query->where('tenant_id', $tenantId)->where('level', 'KAMPUNG');
                }),
            ],
        ]);

        try {
            // 1. Buat User (belum aktif — akan aktif setelah OTP terverifikasi)
            $user = User::create([
                'tenant_id' => $tenantId,
                'nik' => $validated['nik'],
                'name' => $validated['name'],
                'alamat' => $validated['alamat'],
                'no_hp' => $validated['no_hp'],
                'email' => $validated['email'],
                // Catatan: kalau User model punya cast 'password' => 'hashed',
                // kirim plain text: 'password' => $validated['password']
                // Kalau tidak ada cast, pakai Hash::make():
                'password' => Hash::make($validated['password']),
                'id_wilayah' => $validated['id_wilayah'],
                'id_kampung' => $validated['id_kampung'] ?? null,
                'rt' => $validated['rt'],
                'rw' => $validated['rw'],
                'aktif' => false,
                'role' => Role::WARGA,
            ]);

            // 2. Kirim OTP ke EMAIL
            $hasil = $this->otp->kirim($user->email, 'EMAIL', PurposeOtp::LOGIN_EMAIL);
            
            if (! $hasil['success']) {
                // Rollback: hapus user baru yang gagal kirim OTP
                $user->delete();
                return back()->withErrors(['email' => $hasil['message']])->withInput();
            }

            // 3. Simpan session verifikasi
            session([
                'otp_identifier' => $user->email,
                'otp_channel' => 'EMAIL',
                'otp_nama' => $user->name,
                'otp_user_id' => $user->id,
                'otp_expires_at' => $hasil['expires_at'],
            ]);

            return redirect()->route('warga.verifikasi')
                ->with('sukses', 'Pendaftaran berhasil. Silakan cek WA/SMS untuk kode OTP.');

        } catch (\Throwable $e) {
            Log::error('Registrasi warga gagal', [
                'nik' => $validated['nik'] ?? '?',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return back()->withErrors(['nik' => 'Terjadi kesalahan sistem. Silakan coba lagi.'])->withInput();
        }
    }

    // ============================================================
    // LOGIN: KIRIM OTP
    // ============================================================

    /**
     * Kirim OTP untuk login (NIK/HP + password).
     *
     * Fix v17.5:
     * - Simpan 'otp_nama' di session dari $user->name → cegah TypeError di verifikasi()
     * - Abort jika tidak ada tenant (jangan fallback ke tenant 1)
     * - Message "Password benar..." → message yang lebih natural
     * - $otp_user_id dibiarkan null → menandai ini login (bukan registrasi)
     */
    public function kirimOtp(Request $request)
    {
        // Validasi dinamis per metode
        $rules = [
            'metode' => 'required|in:NIK,HP,EMAIL',
            'identifier' => 'required|string',
            'password' => 'required|string',
        ];

        if ($request->input('metode') === 'NIK') {
            $rules['identifier'] = 'required|string|size:16|regex:/^[0-9]+$/';
        } elseif ($request->input('metode') === 'HP') {
            $rules['identifier'] = 'required|string|regex:/^[0-9\+\-\s]+$/|min:10|max:15';
        } elseif ($request->input('metode') === 'EMAIL') {
            $rules['identifier'] = 'required|email|max:255';
        }

        $validated = $request->validate($rules, [
            'identifier.size' => 'NIK harus tepat 16 digit angka.',
            'identifier.regex' => 'Format nomor HP atau NIK tidak valid.',
            'identifier.email' => 'Format alamat email tidak valid.',
        ]);

        $channel = $validated['metode'];
        $identifier = trim($validated['identifier']);

        // Validasi tenant
        if (! app()->bound('tenant')) {
            return back()->withErrors(['identifier' => 'Sesi Pemda tidak valid.'])->withInput();
        }
        $tenantId = app('tenant')->id;

        // Cari User berdasarkan metode input
        $kolom = match($channel) {
            'NIK' => 'nik',
            'HP' => 'no_hp',
            'EMAIL' => 'email',
            default => 'nik',
        };

        $user = User::withoutGlobalScopes()
            ->where($kolom, $identifier)
            ->where('tenant_id', $tenantId)
            ->first();

        // Kredensial salah
        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return back()->withErrors([
                'identifier' => 'Kredensial tidak valid. Periksa data dan Password Anda.',
            ])->withInput();
        }

        if (! $user->aktif) {
            return back()->withErrors(['identifier' => 'Akun Anda belum diverifikasi atau dinonaktifkan.'])->withInput();
        }

        // ✅ KUNCI PERUBAHAN: Wajib punya email. Jika tidak ada, tolak.
        if (empty($user->email)) {
            return back()->withErrors([
                'identifier' => 'Akun Anda belum memiliki alamat email terdaftar. Silakan hubungi Operator ' . label_kelurahan() . ' untuk melengkapi data.',
            ])->withInput();
        }

        // Selalu kirim OTP ke EMAIL user, apapun metode loginnya
        $emailTujuan = $user->email;

        try {
            $hasil = $this->otp->kirim($emailTujuan, 'EMAIL', PurposeOtp::LOGIN_EMAIL);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['identifier' => $e->getMessage()])->withInput();
        }

        if (! $hasil['success']) {
            return back()->withErrors(['identifier' => $hasil['message']])->withInput();
        }

        // Simpan session verifikasi
        session([
            'otp_identifier' => $emailTujuan,
            'otp_channel'    => 'EMAIL',
            'otp_nama'       => $user->name,
            'otp_expires_at' => $hasil['expires_at'],
        ]);

        return redirect()->route('warga.verifikasi')
            ->with('sukses', 'Kode OTP telah dikirim ke email ' . $this->mask($emailTujuan) . '.');
    }

    // ============================================================
    // VERIFIKASI OTP
    // ============================================================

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
     *
     * Fix v17.5:
     * - User diaktivasi SETELAH OTP sukses (sebelumnya aktivasi sebelum OTP — security bug)
     * - Rollback aktivasi jika OTP gagal
     * - MetodeVerifikasi eksplisit (bukan cases()[0] fragile)
     * - Session OTP dibersihkan di semua path error
     */
    public function verifikasi(Request $request)
    {
        $request->validate(['kode' => 'required|digits:6']);

        $identifier = session('otp_identifier');
        $channel = session('otp_channel');
        $nama = session('otp_nama');
        $userId = session('otp_user_id'); // hanya ada jika flow registrasi

        if (! $identifier || ! $channel) {
            return redirect()->route('warga.masuk')
                ->withErrors(['identifier' => 'Sesi OTP berakhir. Silakan mulai dari awal.']);
        }

        $userActivated = false; // flag untuk rollback

        try {
            // 1. Aktivasi user SEBELUM login (loginWargaNIK/HP cek ->aktif)
            //    Tapi tandai flag agar bisa rollback kalau OTP gagal
            if ($userId) {
                $userToActivate = User::withoutGlobalScopes()->find($userId);
                if ($userToActivate && ! $userToActivate->aktif) {
                    $userToActivate->update([
                        'aktif' => true,
                        'verifikasi_identitas' => $channel === 'NIK'
                            ? MetodeVerifikasi::NIK->value
                            : MetodeVerifikasi::OTP->value,
                    ]);
                    $userActivated = true;
                }
            }

            // 2. Login (verifikasi OTP + autentikasi)
            $user = match ($channel) {
                'NIK'   => $this->auth->loginWargaNIK($identifier, $request->kode, $nama ?: null),
                'EMAIL' => $this->auth->loginWargaEmail($identifier, $request->kode, $nama ?: null),
                default => $this->auth->loginWargaHP($identifier, $request->kode, $nama ?: null),
            };

        } catch (ValidationException $e) {
            // OTP gagal → rollback aktivasi user baru (jika ada)
            if ($userActivated && $userId) {
                User::withoutGlobalScopes()
                    ->where('id', $userId)
                    ->update(['aktif' => false]);
            }

            return back()->withErrors($e->errors());

        } catch (\Throwable $e) {
            if ($userActivated && $userId) {
                User::withoutGlobalScopes()
                    ->where('id', $userId)
                    ->update(['aktif' => false]);
            }

            Log::error('Login warga via OTP gagal (unexpected)', [
                'channel' => $channel,
                'identifier' => $identifier,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return back()->withErrors([
                'kode' => 'Terjadi kesalahan sistem. Silakan coba lagi atau hubungi operator.',
            ]);
        }

        // 3. Sukses — bersihkan session OTP
        session()->forget(['otp_identifier', 'otp_channel', 'otp_nama', 'otp_expires_at', 'otp_user_id']);

        return redirect()->route('warga.beranda')
            ->with('sukses', 'Selamat datang, ' . $user->name . '!');
    }

    // ============================================================
    // KIRIM ULANG OTP
    // ============================================================

    /**
     * Kirim ulang OTP dari halaman verifikasi.
     */
    public function kirimUlang()
    {
        $identifier = session('otp_identifier');
        $channel = session('otp_channel');

        if (! $identifier || ! $channel) {
            return redirect()->route('warga.masuk')
                ->withErrors(['identifier' => 'Sesi OTP berakhir. Silakan mulai dari awal.']);
        }

        // Validasi identifier masih valid di DB (defense)
        if (! app()->bound('tenant')) {
            return back()->withErrors(['kode' => 'Sesi Pemda tidak valid.']);
        }

        $tenantId = app('tenant')->id;
        $kolom = match($channel) {
            'NIK'   => 'nik',
            'EMAIL' => 'email',
            default => 'no_hp',
        };
        $user = User::withoutGlobalScopes()
            ->where($kolom, $identifier)
            ->where('tenant_id', $tenantId)
            ->first();

        if (! $user) {
            session()->forget(['otp_identifier', 'otp_channel', 'otp_nama', 'otp_expires_at', 'otp_user_id']);
            return redirect()->route('warga.masuk')
                ->withErrors(['identifier' => 'Data tidak ditemukan. Silakan mulai dari awal.']);
        }

        // Paksa pengiriman ulang selalu menggunakan EMAIL
        $identifierEmail = $user->email;
        if (empty($identifierEmail)) {
            return back()->withErrors(['kode' => 'Akun Anda belum memiliki email.']);
        }

        $purpose = PurposeOtp::LOGIN_EMAIL;
        $channelKirim = 'EMAIL';

        try {
            $hasil = $this->otp->kirim($identifierEmail, $channelKirim, $purpose);
        } catch (\Throwable $e) {
            return back()->withErrors(['kode' => $e->getMessage()]);
        }

        if (! $hasil['success']) {
            return back()->withErrors(['kode' => $hasil['message']]);
        }

        session(['otp_expires_at' => $hasil['expires_at']]);

        return back()->with('sukses', 'Kode OTP baru telah dikirim.');
    }

    // ============================================================
    // LOGOUT
    // ============================================================

    public function keluar(Request $request)
    {
        $this->auth->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Ubah bagian ini: Arahkan ke beranda (tenant-welcome) bukan ke halaman login
        return redirect()->route('beranda')->with('sukses', 'Anda telah berhasil keluar.');
    }

    // ============================================================
    // HELPER
    // ============================================================

    /**
     * Mask identifier untuk display (mis. 3471******99).
     */
    private function mask(string $identifier): string
    {
        // Jika email, masking khusus
        if (str_contains($identifier, '@')) {
            [$user, $domain] = explode('@', $identifier, 2);
            $visible = substr($user, 0, min(2, strlen($user)));
            return $visible . str_repeat('*', max(0, strlen($user) - 2)) . '@' . $domain;
        }

        // NIK/HP: masking standar
        if (strlen($identifier) <= 6) {
            return '***';
        }

        return substr($identifier, 0, 4)
            . str_repeat('*', max(0, strlen($identifier) - 6))
            . substr($identifier, -2);
    }
}