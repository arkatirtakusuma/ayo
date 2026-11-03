<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserBelongsToTenant
{
    /**
     * Phase 4.7: Pastikan user yang sudah login benar-benar milik tenant subdomain aktif.
     *
     * Kasus yang ditangani:
     * 1. User A (tenant X) login → pindah tab ke subdomain tenant Y → session masih aktif di Y
     * 2. Cookie session terbawa jika SESSION_DOMAIN=.ayo.test
     * 3. User login di tab lama, lalu tenant diganti di DB — session stale
     *
     * Exception:
     * - ADMIN (Super Admin SaaS) bypass semua tenant check (Phase 4.6)
     * - User tidak login → skip (biarkan Authenticate yang handle)
     * - Tidak ada tenant aktif (route global) → skip
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Tidak login → lanjut (Authenticate middleware akan handle)
        if (! $user) {
            return $next($request);
        }

        // ADMIN (SaaS) boleh lintas tenant — Phase 4.6
        if ($user->role === Role::ADMIN) {
            return $next($request);
        }

        $tenant = app()->bound('tenant') ? app('tenant') : null;

        // Tidak ada tenant (misal route global /admin di main domain) → lanjut
        if (! $tenant) {
            return $next($request);
        }

        if ((int) $user->tenant_id !== (int) $tenant->id) {
            // Log audit
            \Log::warning('Session cross-tenant DIBATALKAN', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'user_role' => $user->role->value,
                'user_tenant_id' => $user->tenant_id,
                'subdomain_tenant_id' => $tenant->id,
                'subdomain_tenant_kode' => $tenant->kode_tenant,
                'url' => $request->fullUrl(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => now()->toIso8601String(),
            ]);

            // Force logout + invalidate session
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // ✅ FIX: route name sesuai routes/web.php (operator.masuk, bukan operator.login)
            $loginRoute = $user->isWarga() ? 'warga.masuk' : 'operator.masuk';

            return redirect()
                ->route($loginRoute)
                ->withErrors([
                    'email' => 'Sesi Anda tidak valid untuk Pemda ini. Silakan login ulang dengan akun yang sesuai.',
                ]);
        }

        return $next($request);
    }
}