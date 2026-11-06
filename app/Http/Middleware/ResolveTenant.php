<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    /**
     * Resolve tenant berdasarkan HTTP_HOST.
     *
     * Urutan prioritas:
     * 1. Cek kolom `domain` di tabel tenants dengan host PERSIS sama
     *    (untuk custom domain seperti musrenbang.jogjakota.go.id)
     * 2. Fallback: ekstrak subdomain (untuk subdomain.ayo.test)
     * 3. Jika tetap tidak ketemu, forget instance (dianggap bukan tenant)
     *
     * Middleware ini TIDAK memblokir akses. Pemblokiran dilakukan oleh
     * RequireTenant untuk route yang butuh tenant.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower($request->getHost());

        // Lewati domain utama (SaaS admin & landing page publik)
        $mainDomain = strtolower(config('app.main_domain', 'ayo.test'));
        if ($host === $mainDomain || $host === 'www.' . $mainDomain) {
            // PASTIKAN MEMORI TENANT BERSIH SAAT AKSES DOMAIN UTAMA
            if (app()->bound('tenant')) {
                app()->forgetInstance('tenant');
            }
            return $next($request);
        }

        // ============================================================
        // LAYER 1: Exact Match (Custom Domain)
        // Cari tenant dengan kolom 'domain' persis sama dengan host
        // ============================================================
        $tenant = Tenant::withoutGlobalScopes()
            ->where('aktif', true)
            ->where('domain', $host)
            ->first();

        // ============================================================
        // LAYER 2: Fallback Subdomain Extraction (SaaS Subdomain)
        // Jika pakai subdomain.ayo.test
        // ============================================================
        if (! $tenant) {
            $subdomain = $this->extractSubdomain($host, $mainDomain);

            if ($subdomain) {
                $tenant = Tenant::withoutGlobalScopes()
                    ->where('aktif', true)
                    ->where(function ($q) use ($subdomain) {
                        // Cari berdasarkan kolom `subdomain` (jika tenant punya)
                        $q->where('subdomain', $subdomain);
                        // Atau fallback ke kode_tenant (huruf besar)
                        $q->orWhere('kode_tenant', strtoupper($subdomain));
                    })
                    ->first();
            }
        }

        // ============================================================
        // Result: bind ke container atau forget
        // ============================================================
        if ($tenant) {
            app()->instance('tenant', $tenant);

            // Debug log untuk verifikasi (bisa dihapus di production)
            if (config('app.debug')) {
                \Log::info('[ResolveTenant] Tenant teridentifikasi', [
                    'host' => $host,
                    'tenant_id' => $tenant->id,
                    'kode' => $tenant->kode_tenant,
                    'via' => $tenant->domain === $host ? 'custom_domain' : 'subdomain',
                ]);
            }
        } else {
            // Pastikan container bersih dari tenant stale (jika ada)
            if (app()->bound('tenant')) {
                app()->forgetInstance('tenant');
            }
        }

        return $next($request);
    }

    /**
     * Ekstrak subdomain dari host berdasarkan main domain.
     *
     * Contoh:
     * - jogjakota.ayo.test + main=ayo.test → jogjakota
     * - sleman.ayo.test + main=ayo.test → sleman
     * - musrenbang.jogjakota.go.id + main=ayo.test → null (bukan subdomain kita)
     * - localhost + main=ayo.test → null
     */
    private function extractSubdomain(string $host, string $mainDomain): ?string
    {
        // Jika host tidak berakhiran main domain, bukan subdomain kita
        // (kecuali untuk testing lokal)
        $suffix = '.' . $mainDomain;

        if (! str_ends_with($host, $suffix)) {
            return null;
        }

        // Ambil bagian sebelum .ayo.test
        $subdomainPart = substr($host, 0, -strlen($suffix));

        // Pastikan hanya 1 level subdomain (bukan a.b.ayo.test)
        if (empty($subdomainPart) || str_contains($subdomainPart, '.')) {
            return null;
        }

        return $subdomainPart;
    }
}