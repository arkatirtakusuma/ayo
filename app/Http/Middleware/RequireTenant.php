<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        // Jika tidak ada tenant yang terdeteksi (berarti diakses dari ayo.test)
        if (!app()->bound('tenant')) {
            // Kita titipkan pesan lewat URL (?err=tenant)
            return redirect()->route('beranda', ['err' => 'tenant']);
        }

        return $next($request);
    }
}