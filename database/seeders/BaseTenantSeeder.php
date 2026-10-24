<?php

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Seeder;

abstract class BaseTenantSeeder extends Seeder
{
    protected function bindTenant(string $kode = 'YOG'): Tenant
    {
        $tenant = Tenant::where('kode_tenant', $kode)->firstOrFail();
        app()->instance('tenant', $tenant);
        return $tenant;
    }
}