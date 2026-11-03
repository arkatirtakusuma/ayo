<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class OperatorAuthController extends Controller
{
    public function __construct(
        private AuthService $auth,
    ) {}

    public function form()
    {
        if (Auth::check()) {
            return redirect()->route('operator.beranda');
        }

        return view('auth.operator-masuk');
    }

    public function masuk(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'remember' => 'nullable|boolean',
        ]);

        try {
            // ✅ FIX: loginOperator return User object (bukan array)
            // Kalau gagal (wrong password, cross-tenant, inactive), throw ValidationException
            $user = $this->auth->loginOperator(
                $validated['email'],
                $validated['password'],
                (bool) ($validated['remember'] ?? false),
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        } catch (\Throwable $e) {
            \Log::error('Login operator gagal (unexpected)', [
                'email' => $validated['email'],
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return back()->withErrors([
                'email' => 'Terjadi kesalahan sistem. Coba lagi atau hubungi administrator.',
            ])->withInput();
        }

        return redirect()->route('operator.beranda')
            ->with('sukses', 'Selamat datang, ' . $user->name . '!');
    }

    public function keluar(Request $request)
    {
        $this->auth->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('operator.masuk');
    }
}