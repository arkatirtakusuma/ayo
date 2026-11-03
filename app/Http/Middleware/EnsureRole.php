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
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        // ✅ Phase 4.6: Super Admin bypass semua role check
        // ADMIN = superset dari semua role. Setiap bypass tetap dicatat.
        if ($user->role === \App\Enums\Role::ADMIN) {
            // Audit jika mengakses role selain ADMIN (privilege escalation tracked)
            $targetRoles = array_map(fn ($r) => $r, $roles);
            if (! in_array(\App\Enums\Role::ADMIN->value, $targetRoles, true)) {
                \Log::warning('Super Admin mengakses route role-lain', [
                    'user_id' => $user->id,
                    'user_email' => $user->email,
                    'target_roles' => $targetRoles,
                    'url' => $request->fullUrl(),
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            }

            return $next($request);
        }

        // Role biasa — cek match (existing behavior)
        if (! in_array($user->role->value, $roles, true)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}