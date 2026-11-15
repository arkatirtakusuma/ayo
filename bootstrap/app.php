<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        /*
        |------------------------------------------------------------------
        | WEB MIDDLEWARE GROUP
        |------------------------------------------------------------------
        | Urutan eksekusi (outer → inner):
        |   1. IdentifyTenant         — identifikasi tenant dari subdomain
        |   2. ResolveTenant          — bind tenant ke container (app()->instance)
        |   3. EnsureUserBelongsToTenant — Phase 4.7: cek user.tenant_id === tenant.id
        |                                (kecuali ADMIN/SaaS). Cegah cross-tenant session.
        |
        | Konsolidasi: 2 append sebelumnya digabung, plus tambah middleware baru.
        */
        $middleware->web(append: [
            \App\Http\Middleware\IdentifyTenant::class,
            \App\Http\Middleware\ResolveTenant::class,
            \App\Http\Middleware\EnsureUserBelongsToTenant::class,
        ]);

        /*
        |------------------------------------------------------------------
        | ROUTE MIDDLEWARE ALIAS
        |------------------------------------------------------------------
        | - role          : cek role user (dengan ADMIN bypass via EnsureRole)
        | - require.tenant: blokir akses tanpa subdomain (existing, via RequireTenant)
        |                   Catatan: kalau middleware ini belum didefinisikan sebagai alias,
        |                   tambahkan di sini.
        */
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
            'require.tenant' => \App\Http\Middleware\RequireTenant::class,
            // Phase 4.7: opsional, untuk pemakaian eksplisit di route (defense-in-depth).
            // Meski sudah di-append global di atas, alias ini berguna kalau mau selective enforcement.
            'ensure.belongs.tenant' => \App\Http\Middleware\EnsureUserBelongsToTenant::class,
        ]);

        /*
        |------------------------------------------------------------------
        | REDIRECT GUESTS
        |------------------------------------------------------------------
        | Guest (belum login) yang akses route berikut:
        |   - /operator/*  → login operator (subdomain-aware)
        |   - /admin/*     → login operator (SaaS admin pakai login yang sama)
        |   - lainnya      → login warga
        */
        $middleware->redirectGuestsTo(function ($request) {
            if ($request->is('operator/*') || $request->is('admin/*')) {
                return route('operator.masuk');
            }
            return route('warga.masuk');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Rate limit (429) — response JSON-friendly untuk endpoint AI rekomendasi
        $exceptions->render(function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, Request $request) {
            if ($request->expectsJson() || $request->is('warga/usulan/api-rekomendasi')) {
                $retryAfter = (int) ($e->getHeaders()['Retry-After'] ?? 60);
                return response()->json([
                    'status' => 'rate_limit',
                    'message' => "Terlalu banyak permintaan. Silakan tunggu {$retryAfter} detik sebelum mencoba lagi.",
                    'retry_after' => $retryAfter,
                ], 429);
            }
        });
    })->create();