<?php

use App\Models\Tenant;

/*
|--------------------------------------------------------------------------
| AYO — Helper Terminologi Wilayah
|--------------------------------------------------------------------------
| Terminologi wilayah berbeda antar Pemda:
|
|   Level         | Kota (Yogyakarta)  | Kabupaten (Sleman) | Fallback
|   --------------|--------------------|--------------------|----------
|   Induk         | Kota               | Kabupaten          | Kota
|   Wilayah       | Kemantren          | Kapanewon          | Kecamatan
|   Kelurahan     | Kelurahan          | Kalurahan          | Kelurahan
|   Kampung       | Kampung            | Padukuhan          | Kampung
|
| Setiap helper punya 3 varian: normal, lowercase, UPPERCASE,
| ditambah helper format_* untuk gabung label + nama.
|
| Semua helper otomatis fallback jika tenant belum ter-bind.
*/

// ============================================================
// TENANT
// ============================================================

if (! function_exists('tenant_aktif')) {
    /**
     * Ambil tenant yang sedang aktif di container.
     * Null jika belum di-bind (mis. di CLI).
     */
    function tenant_aktif(): ?Tenant
    {
        return app()->bound('tenant') ? app('tenant') : null;
    }
}

// ============================================================
// LEVEL WILAYAH (Kecamatan / Kemantren / Kapanewon)
// ============================================================

if (! function_exists('label_wilayah')) {
    /**
     * Label wilayah tingkat kecamatan. Contoh: "Kemantren".
     */
    function label_wilayah(): string
    {
        return tenant_aktif()?->labelWilayah() ?? 'Kecamatan';
    }
}

if (! function_exists('label_wilayah_lower')) {
    /**
     * Versi lowercase — untuk tengah kalimat.
     * Contoh: "Ditolak kemantren: alasan...".
     */
    function label_wilayah_lower(): string
    {
        return strtolower(label_wilayah());
    }
}

if (! function_exists('label_wilayah_upper')) {
    /**
     * Versi UPPERCASE — untuk badge, section header, tabel.
     * Contoh: "KEMANTREN".
     */
    function label_wilayah_upper(): string
    {
        return strtoupper(label_wilayah());
    }
}

// ============================================================
// LEVEL WILAYAH INDUK (Kota / Kabupaten)
// ============================================================

if (! function_exists('label_wilayah_induk')) {
    /**
     * Label wilayah induk. Contoh: "Kabupaten".
     */
    function label_wilayah_induk(): string
    {
        return tenant_aktif()?->labelInduk() ?? 'Kota';
    }
}

if (! function_exists('label_wilayah_induk_lower')) {
    function label_wilayah_induk_lower(): string
    {
        return strtolower(label_wilayah_induk());
    }
}

if (! function_exists('label_wilayah_induk_upper')) {
    function label_wilayah_induk_upper(): string
    {
        return strtoupper(label_wilayah_induk());
    }
}

// ============================================================
// LEVEL KELURAHAN (Kelurahan / Kalurahan)
// ============================================================

if (! function_exists('label_kelurahan')) {
    /**
     * Label kelurahan. Contoh: "Kalurahan".
     */
    function label_kelurahan(): string
    {
        return tenant_aktif()?->labelKelurahan() ?? 'Kelurahan';
    }
}

if (! function_exists('label_kelurahan_lower')) {
    function label_kelurahan_lower(): string
    {
        return strtolower(label_kelurahan());
    }
}

if (! function_exists('label_kelurahan_upper')) {
    function label_kelurahan_upper(): string
    {
        return strtoupper(label_kelurahan());
    }
}

// ============================================================
// LEVEL KAMPUNG (Kampung / Padukuhan)
// ============================================================

if (! function_exists('label_kampung')) {
    /**
     * Label kampung. Contoh: "Padukuhan".
     */
    function label_kampung(): string
    {
        return tenant_aktif()?->labelKampung() ?? 'Kampung';
    }
}

if (! function_exists('label_kampung_lower')) {
    function label_kampung_lower(): string
    {
        return strtolower(label_kampung());
    }
}

if (! function_exists('label_kampung_upper')) {
    function label_kampung_upper(): string
    {
        return strtoupper(label_kampung());
    }
}

// ============================================================
// UTILITAS GABUNGAN (label + nama)
// ============================================================

if (! function_exists('format_wilayah')) {
    /**
     * Format lengkap wilayah: "Kemantren Tegalrejo".
     */
    function format_wilayah(?string $nama): string
    {
        return $nama ? label_wilayah() . ' ' . $nama : label_wilayah();
    }
}

if (! function_exists('format_wilayah_induk')) {
    /**
     * Format lengkap wilayah induk: "Kota Yogyakarta" / "Kabupaten Sleman".
     */
    function format_wilayah_induk(?string $nama): string
    {
        return $nama ? label_wilayah_induk() . ' ' . $nama : label_wilayah_induk();
    }
}

if (! function_exists('format_kelurahan')) {
    /**
     * Format lengkap kelurahan: "Kalurahan Sinduadi".
     */
    function format_kelurahan(?string $nama): string
    {
        return $nama ? label_kelurahan() . ' ' . $nama : label_kelurahan();
    }
}

if (! function_exists('format_kampung')) {
    /**
     * Format lengkap kampung: "Padukuhan Bumijo".
     */
    function format_kampung(?string $nama): string
    {
        return $nama ? label_kampung() . ' ' . $nama : label_kampung();
    }
}

// ============================================================
// ALIAS BACKWARD-COMPATIBLE
// ============================================================
// Nama lama yang mungkin sudah dipakai di view/kode lain.
// Semua delegasi ke helper utama di atas.

if (! function_exists('label_induk')) {
    /**
     * Alias dari label_wilayah_induk().
     */
    function label_induk(): string
    {
        return label_wilayah_induk();
    }
}

if (! function_exists('label_induk_lower')) {
    function label_induk_lower(): string
    {
        return label_wilayah_induk_lower();
    }
}

if (! function_exists('label_induk_upper')) {
    function label_induk_upper(): string
    {
        return label_wilayah_induk_upper();
    }
}

if (! function_exists('format_induk')) {
    function format_induk(?string $nama): string
    {
        return format_wilayah_induk($nama);
    }
}

if (! function_exists('tahun_siklus_aktif')) {
    /**
     * Mendapatkan tahun siklus perencanaan (N+1 atau N+2).
     * Jika bulan Okt-Des, maka perencanaan untuk 2 tahun ke depan.
     * Jika bulan Jan-Sep, maka perencanaan untuk 1 tahun ke depan.
     */
    function tahun_siklus_aktif(): int
    {
        $bulan = (int) date('n');
        $tahun = (int) date('Y');

        if ($bulan >= 10) {
            return $tahun + 2; // Okt-Des (Persiapan Musrenbang tahun depan)
        }
        
        return $tahun + 1; // Jan-Sep
    }
}