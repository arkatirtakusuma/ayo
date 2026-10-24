<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IdentifyTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost(); // mis. "ayo.jogjakota.go.id" atau "127.0.0.1"

        // Cari tenant berdasarkan domain
        $tenant = Tenant::where('domain', $host)
            ->where('aktif', true)
            ->first();

        // Fallback khusus lingkungan lokal
        if (! $tenant && app()->environment('local')) {
            $tenant = Tenant::where('aktif', true)->first();
        }

        if (! $tenant) {
            abort(404, 'Tenant tidak ditemukan untuk domain ini.');
        }

        // Simpan tenant di container agar bisa diakses trait BelongsToTenant
        app()->instance('tenant', $tenant);

        return $next($request);
    }
}