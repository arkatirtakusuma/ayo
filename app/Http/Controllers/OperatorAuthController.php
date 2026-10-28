<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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

        $hasil = $this->auth->loginOperator(
            $validated['email'],
            $validated['password'],
            (bool) ($validated['remember'] ?? false),
        );

        if (! $hasil['success']) {
            return back()->withErrors(['email' => $hasil['message']])->withInput();
        }

        return redirect()->route('operator.beranda')
            ->with('sukses', 'Selamat datang, ' . ($hasil['user']->name ?? 'Operator') . '!');
    }

    public function keluar(Request $request)
    {
        $this->auth->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('operator.masuk');
    }
}