<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWargaIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && auth()->user()->role === \App\Enums\Role::WARGA && !auth()->user()->is_verified) {
            return redirect()->route('warga.verifikasi')->withErrors(['kode' => 'Silakan verifikasi nomor HP Anda terlebih dahulu.']);
        }
        return $next($request);
    }
}
