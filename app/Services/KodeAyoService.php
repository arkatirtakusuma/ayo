<?php

namespace App\Services;

use App\Models\ItemKamusUsulan;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class KodeAyoService
{
    /**
     * Generate kode AYO berikutnya untuk item kamus tertentu.
     *
     * Format: AYO-{TENANT}-{TAHUN}-{KATEGORI}-{SEQ}
     * Contoh: AYO-YOG-2027-PU-022-000001
     *
     * Wajib dipanggil di dalam transaksi database agar lock konsisten.
     */
    public function generate(ItemKamusUsulan $item, ?Tenant $tenant = null): string
    {
        $tenant ??= app('tenant');

        if (! $tenant) {
            throw new \RuntimeException('Tenant tidak ter-bind. Pastikan middleware IdentifyTenant aktif.');
        }

        $tahun = $item->tahun_kamus;
        $kodeKategori = $item->kategori->kode_kategori;

        // Lock row untuk mencegah race condition
        $sequence = DB::table('kode_ayo_sequence')
            ->where('tenant_id', $tenant->id)
            ->where('tahun', $tahun)
            ->where('kode_kategori', $kodeKategori)
            ->lockForUpdate()
            ->first();

        if ($sequence) {
            $nextSeq = $sequence->last_sequence + 1;

            DB::table('kode_ayo_sequence')
                ->where('id', $sequence->id)
                ->update([
                    'last_sequence' => $nextSeq,
                    'updated_at' => now(),
                ]);
        } else {
            $nextSeq = 1;

            DB::table('kode_ayo_sequence')->insert([
                'tenant_id' => $tenant->id,
                'tahun' => $tahun,
                'kode_kategori' => $kodeKategori,
                'last_sequence' => $nextSeq,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $seqPadded = str_pad((string) $nextSeq, 6, '0', STR_PAD_LEFT);

        return sprintf(
            'AYO-%s-%d-%s-%s',
            $tenant->kode_tenant,
            $tahun,
            $kodeKategori,
            $seqPadded
        );
    }

    /**
     * Cek apakah kode AYO sudah dipakai (untuk validasi manual).
     */
    public function exists(string $kodeAyo): bool
    {
        return \App\Models\Usulan::withoutGlobalScopes()
            ->where('kode_ayo', $kodeAyo)
            ->exists();
    }

    /**
     * Lihat sequence terakhir untuk kategori tertentu (untuk debugging).
     */
    public function peek(ItemKamusUsulan $item, ?Tenant $tenant = null): int
    {
        $tenant ??= app('tenant');

        return (int) DB::table('kode_ayo_sequence')
            ->where('tenant_id', $tenant->id)
            ->where('tahun', $item->tahun_kamus)
            ->where('kode_kategori', $item->kategori->kode_kategori)
            ->value('last_sequence') ?? 0;
    }
}