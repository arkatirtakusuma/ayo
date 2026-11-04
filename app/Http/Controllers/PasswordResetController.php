<?php

namespace App\Http\Controllers;

use App\Mail\ResetPasswordMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    /**
     * Tampilkan form input email.
     */
    public function showLinkRequestForm()
    {
        return view('auth.forgot-password');
    }

    /**
     * Kirim link reset ke email.
     */
    public function sendResetLinkEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        // Cari user HANYA di tenant (subdomain) yang sedang aktif
        $user = User::withoutGlobalScopes()
            ->where('tenant_id', app('tenant')->id)
            ->where('email', $request->email)
            ->first();

        if (! $user) {
            return back()->withErrors(['email' => 'Email tidak ditemukan di Pemda ini. Pastikan Anda mengakses subdomain yang benar.']);
        }

        // Buat token unik
        $token = Str::random(60);

        // Simpan token ke database (timpa jika sudah ada)
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['email' => $user->email, 'token' => Hash::make($token), 'created_at' => now()]
        );

        // Kirim email
        try {
            Mail::to($user->email)->send(new ResetPasswordMail($user, $token));
        } catch (\Throwable $e) {
            \Log::error('Gagal kirim email reset password: ' . $e->getMessage());
            return back()->withErrors(['email' => 'Gagal mengirim email. Hubungi administrator.']);
        }

        return back()->with('sukses', 'Tautan reset password telah dikirim ke email Anda.');
    }

    /**
     * Tampilkan form reset password.
     */
    public function showResetForm(Request $request, $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->email
        ]);
    }

    /**
     * Proses simpan password baru.
     */
    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:6|confirmed',
        ]);

        // Cari user di tenant aktif
        $user = User::withoutGlobalScopes()
            ->where('tenant_id', app('tenant')->id)
            ->where('email', $request->email)
            ->first();

        if (! $user) {
            return back()->withErrors(['email' => 'Email tidak terdaftar.']);
        }

        // Cek token di database
        $record = DB::table('password_reset_tokens')->where('email', $request->email)->first();

        if (! $record || ! Hash::check($request->token, $record->token)) {
            return back()->withErrors(['email' => 'Token reset password tidak valid atau sudah kedaluwarsa.']);
        }

        // Cek kadaluwarsa (60 menit)
        if (\Carbon\Carbon::parse($record->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return back()->withErrors(['email' => 'Token sudah kedaluwarsa. Silakan minta tautan baru.']);
        }

        // Update password user
        $user->forceFill([
            'password' => Hash::make($request->password)
        ])->save();

        // Hapus token agar tidak bisa dipakai 2x
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return redirect()->route('warga.masuk')->with('sukses', 'Password berhasil diubah. Silakan login kembali.');
    }
}