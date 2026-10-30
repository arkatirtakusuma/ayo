<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Tenant;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();
        $parts = explode('.', $host);
        
        // Jika mengakses ayo.test (tanpa subdomain) atau www
        if (count($parts) <= 2 || $parts[0] === 'www') {
            app()->forgetInstance('tenant'); // <-- Tambahkan ini agar bersih
            return $next($request);
        }

        $subdomain = $parts[0];
        $tenant = Tenant::where('domain', 'like', $subdomain . '.%')
            ->orWhere('domain', $subdomain)
            ->first();

        if (!$tenant) {
            abort(404, 'Pemda tidak ditemukan atau belum terdaftar.');
        }

        // Daftarkan tenant ke container
        app()->instance('tenant', $tenant);

        return $next($request);
    }
}