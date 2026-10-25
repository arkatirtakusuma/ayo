<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Gunakan: ->middleware('role:BAPPEDA') atau ->middleware('role:OP_KELURAHAN,OP_KECAMATAN')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            // Redirect ke halaman login sesuai konteks
            if ($request->is('operator/*')) {
                return redirect()->route('operator.masuk');
            }
            return redirect()->route('warga.masuk');
        }

        if (! $user->aktif) {
            auth()->logout();
            return redirect()->route('warga.masuk')
                ->withErrors(['akun' => 'Akun Anda dinonaktifkan. Hubungi administrator.']);
        }

        $userRole = $user->role?->value;

        if (! in_array($userRole, $roles, true)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}