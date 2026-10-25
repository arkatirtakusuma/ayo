<?php

use App\Models\Tenant;

if (! function_exists('tenant_aktif')) {
    function tenant_aktif(): ?Tenant
    {
        return app()->bound('tenant') ? app('tenant') : null;
    }
}

if (! function_exists('label_wilayah')) {
    /**
     * Label wilayah tingkat kecamatan: "Kecamatan" / "Kemantren" / "Kapanewon".
     */
    function label_wilayah(): string
    {
        return tenant_aktif()?->labelWilayah() ?? 'Kecamatan';
    }
}

if (! function_exists('label_induk')) {
    /**
     * Label wilayah induk: "Kota" / "Kabupaten".
     */
    function label_induk(): string
    {
        return tenant_aktif()?->labelInduk() ?? 'Kota';
    }
}

if (! function_exists('label_wilayah_lower')) {
    /**
     * Versi lowercase untuk dipakai di tengah kalimat.
     */
    function label_wilayah_lower(): string
    {
        return strtolower(label_wilayah());
    }
}