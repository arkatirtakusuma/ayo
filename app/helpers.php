<?php

use App\Models\Tenant;
use App\Models\Usulan;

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

// ============================================================
// STATUS USULAN UNTUK WARGA (STATE MACHINE)
// ============================================================

if (! function_exists('status_label_warga')) {
    /**
     * Mendapatkan label status yang ramah warga (State Machine).
     * Membaca relasi rekap_kota untuk status tingkat Pemkot.
     */
    function status_label_warga(Usulan $usulan): string
    {
        // 1. Jika usulan sudah masuk Rekap Kota (Bappeda)
        if ($usulan->rekapKota) {
            $rekap = $usulan->rekapKota;
            $hasil = optional($rekap->hasil_musrenbang_kota)->value;

            // Tahap Akhir (Setelah Forum Musrenbang)
            if ($hasil) {
                return match($hasil) {
                    'MASUK_APBD' => 'Disetujui APBD',
                    'ASPIRASI_DPRD' => 'Menjadi Aspirasi DPRD',
                    'DITUNDA' => 'Ditunda Tahun Depan',
                    'DITOLAK_MUSRENBANG' => 'Ditolak Forum Musrenbang',
                    'TIDAK_LAYAK' => 'Ditolak Bappeda',
                    default => 'Selesai Diproses'
                };
            }

            // Tahap Menengah (TAPD & Kelayakan)
            if ($rekap->status->value === 'DITOLAK') {
                return 'Ditolak Bappeda';
            }
            if ($rekap->layak_musrenbang_kota) {
                return 'Layak ke Musrenbang Kota';
            }
            if (in_array($rekap->status->value, ['BARU', 'DIBAHAS'])) {
                return 'Sedang Dibahas Pemkot';
            }
            if ($rekap->status->value === 'SELESAI') {
                return 'Selesai Diproses';
            }
        }

        // 2. Jika belum masuk Rekap Kota (Masih di Kelurahan/Kecamatan/SKPD)
        return match($usulan->status->value) {
            'USULAN_BARU' => 'Menunggu Verifikasi Kelurahan',
            'DIVERIFIKASI' => 'Sedang Diverifikasi',
            'DITERUSKAN_KE_KECAMATAN' => 'Diteruskan ke Kecamatan',
            'DITERUSKAN_KE_SKPD' => 'Diteruskan ke SKPD',
            'DITINDAKLANJUTI' => 'Sedang Ditindaklanjuti',
            'SELESAI' => 'Selesai',
            'DITOLAK_KELURAHAN', 'DITOLAK_KECAMATAN', 'DITOLAK_SKPD' => 'Ditolak',
            default => ucwords(strtolower(str_replace('_', ' ', $usulan->status->value))),
        };
    }
}

if (! function_exists('status_warna_warga')) {
    /**
     * Mendapatkan class CSS warna badge status warga.
     */
    function status_warna_warga(Usulan $usulan): string
    {
        $label = status_label_warga($usulan);
        
        if (in_array($label, ['Disetujui APBD', 'Menjadi Aspirasi DPRD', 'Layak ke Musrenbang Kota', 'Selesai'])) {
            return 'bg-green-100 text-green-700 dark:bg-green-500/20 dark:text-green-400';
        }
        if (in_array($label, ['Ditolak Bappeda', 'Ditolak Forum Musrenbang', 'Ditolak'])) {
            return 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400';
        }
        if (in_array($label, ['Sedang Dibahas Pemkot', 'Menunggu Verifikasi Kelurahan', 'Sedang Diverifikasi'])) {
            return 'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400';
        }
        
        return 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400'; 
    }

    if (! function_exists('pengaturan_umum')) {
        /**
         * Mendapatkan data PengaturanUmum untuk tenant aktif.
         * Menggunakan static caching agar tidak query berulang kali.
         */
        function pengaturan_umum(): ?\App\Models\PengaturanUmum
        {
            static $setting = null;
            static $resolved = false;
    
            if ($resolved) {
                return $setting;
            }
    
            $resolved = true;
            $tenant = tenant_aktif();
            
            if ($tenant) {
                $setting = \App\Models\PengaturanUmum::getData($tenant->id);
            }
    
            return $setting;
        }
    }
}