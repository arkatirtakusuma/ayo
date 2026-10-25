<?php

namespace App\Services;

use App\Models\Usulan;
use Illuminate\Support\Facades\DB;

class KodeUnikWargaService
{
    /**
     * Alfabet tanpa karakter ambigu (0/O, 1/I/L).
     * 32 karakter → 32^6 ≈ 1 miliar kombinasi.
     */
    private const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    private const PANJANG = 6;

    private const MAKS_PERCOBAAN = 10;

    /**
     * Generate kode unik warga untuk usulan dan simpan ke database.
     * Idempoten: jika usulan sudah punya kode, kembalikan yang ada.
     */
    public function generate(Usulan $usulan): string
    {
        if ($usulan->kode_unik_warga) {
            return $usulan->kode_unik_warga;
        }

        $tenantKode = $this->kodeTenant($usulan);
        $kode = $this->generateUnik($tenantKode);

        $usulan->forceFill(['kode_unik_warga' => $kode])->save();
        $usulan->refresh();

        return $kode;
    }

    /**
     * Cari usulan dari kode unik warga.
     * Mengembalikan null jika kode tidak ada.
     * Tidak memakai global scope tenant, karena warga bisa cek dari domain manapun.
     */
    public function cariDariKode(string $kode): ?Usulan
    {
        $kode = strtoupper(trim($kode));
    
        if (! $this->validasiFormat($kode)) {
            return null;
        }
    
        // Scoped ke tenant aktif (bukan withoutGlobalScopes)
        return Usulan::where('kode_unik_warga', $kode)->first();
    }
    
    /**
     * Validasi format kode unik warga.
     * Format: {KODE_TENANT}-{6_ALFANUM}
     * Contoh: YOG-A7B2C9
     */
    public function validasiFormat(string $kode): bool
    {
        return (bool) preg_match('/^[A-Z]{2,10}-[' . self::ALPHABET . ']{' . self::PANJANG . '}$/', $kode);
    }

    /**
     * Normalisasi input kode dari warga.
     * Terima bentuk seperti "yog-a7b2c9", "YOGA7B2C9", "YOG A7B2C9".
     */
    public function normalisasi(string $input): string
    {
        $input = strtoupper(trim($input));

        // Jika tanpa separator, tambahkan setelah prefix tenant (asumsi 2-10 huruf)
        if (! str_contains($input, '-')) {
            if (preg_match('/^([A-Z]{2,10})([' . self::ALPHABET . ']{' . self::PANJANG . '})$/', $input, $m)) {
                return "{$m[1]}-{$m[2]}";
            }
        }

        return $input;
    }

    /**
     * Generate kode unik baru, pastikan tidak tabrakan.
     */
    private function generateUnik(string $tenantKode): string
    {
        for ($i = 0; $i < self::MAKS_PERCOBAAN; $i++) {
            $acak = $this->generateAcak();
            $kode = "{$tenantKode}-{$acak}";

            $sudahAda = DB::table('usulan')
                ->where('kode_unik_warga', $kode)
                ->exists();

            if (! $sudahAda) {
                return $kode;
            }
        }

        throw new \RuntimeException(
            'Gagal generate kode unik setelah ' . self::MAKS_PERCOBAAN . ' percobaan. '
            . 'Kemungkinan tabrakan terlalu tinggi — periksa panjang atau alfabet.'
        );
    }

    private function generateAcak(): string
    {
        $hasil = '';
        $maks = strlen(self::ALPHABET) - 1;

        for ($i = 0; $i < self::PANJANG; $i++) {
            $hasil .= self::ALPHABET[random_int(0, $maks)];
        }

        return $hasil;
    }

    private function kodeTenant(Usulan $usulan): string
    {
        $tenant = $usulan->tenant
            ?? (app()->bound('tenant') ? app('tenant') : null);

        if (! $tenant) {
            throw new \RuntimeException(
                'Tidak bisa menentukan tenant untuk generate kode unik warga.'
            );
        }

        return strtoupper($tenant->kode_tenant);
    }
}