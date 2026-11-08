<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower($request->getHost());

        $mainDomain = strtolower(config('app.main_domain', 'ayo.test'));
        if ($host === $mainDomain || $host === 'www.' . $mainDomain) {
            if (app()->bound('tenant')) {
                app()->forgetInstance('tenant');
            }
            return $next($request);
        }

        $tenant = Tenant::withoutGlobalScopes()
            ->where('aktif', true)
            ->where('domain', $host)
            ->first();

        if (! $tenant) {
            $subdomain = $this->extractSubdomain($host, $mainDomain);

            if ($subdomain) {
                $tenant = Tenant::withoutGlobalScopes()
                    ->where('aktif', true)
                    ->where(function ($q) use ($subdomain) {
                        $q->where('subdomain', $subdomain);
                        $q->orWhere('kode_tenant', strtoupper($subdomain));
                    })
                    ->first();
            }
        }

        if ($tenant) {
            app()->instance('tenant', $tenant);

            if (config('app.debug')) {
                \Log::info('[ResolveTenant] Tenant teridentifikasi', [
                    'host' => $host,
                    'tenant_id' => $tenant->id,
                    'kode' => $tenant->kode_tenant,
                    'via' => $tenant->domain === $host ? 'custom_domain' : 'subdomain',
                ]);
            }
        } else {
            if (app()->bound('tenant')) {
                app()->forgetInstance('tenant');
            }
        }

        return $next($request);
    }

    private function extractSubdomain(string $host, string $mainDomain): ?string
    {
        $suffix = '.' . $mainDomain;

        if (! str_ends_with($host, $suffix)) {
            return null;
        }

        $subdomainPart = substr($host, 0, -strlen($suffix));

        if (empty($subdomainPart) || str_contains($subdomainPart, '.')) {
            return null;
        }

        return $subdomainPart;
    }
}