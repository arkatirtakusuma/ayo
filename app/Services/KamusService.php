<?php

namespace App\Services;

use App\Enums\StatusKamusTahun;
use App\Models\ItemKamusUsulan;
use App\Models\KamusTahun;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KamusService
{
    /**
     * Gabungkan tahun dari kamus_tahun + tahun_kamus di item.
     * Hasil urut tahun DESC.
     */
    public function listTahun(): Collection
    {
        $dariKamusTahun = KamusTahun::all()->keyBy('tahun_kamus');

        $dariItems = ItemKamusUsulan::query()
            ->select('tahun_kamus', DB::raw('COUNT(*) as total_item'))
            ->groupBy('tahun_kamus')
            ->get()
            ->keyBy('tahun_kamus');

        $semuaTahun = collect($dariKamusTahun->keys())
            ->merge($dariItems->keys())
            ->unique()
            ->sortDesc()
            ->values();

        return $semuaTahun->map(function ($tahun) use ($dariKamusTahun, $dariItems) {
            $kamus = $dariKamusTahun->get($tahun);
            return (object) [
                'tahun'          => (int) $tahun,
                'kamus_tahun_id' => $kamus?->id,
                'status'         => $kamus?->status ?? StatusKamusTahun::DRAFT,
                'dibuka_pada'    => $kamus?->dibuka_pada,
                'ditutup_pada'   => $kamus?->ditutup_pada,
                'total_item'     => (int) ($dariItems->get($tahun)?->total_item ?? 0),
            ];
        });
    }

    /**
     * Clone semua item aktif dari source → target.
     * Set status_perubahan = TETAP, kode_konsep = copy source,
     * id_item_induk = source id, embedding = copy dari source.
     */
    public function clone(int $sourceYear, int $targetYear, User $user): array
    {
        if ($sourceYear === $targetYear) {
            throw new \InvalidArgumentException('Tahun sumber dan target tidak boleh sama.');
        }

        $items = ItemKamusUsulan::where('tahun_kamus', $sourceYear)
            ->where('aktif', true)
            ->orderBy('id')
            ->get();

        if ($items->isEmpty()) {
            throw new \RuntimeException("Tidak ada item aktif di tahun {$sourceYear} untuk di-clone.");
        }

        $existing = ItemKamusUsulan::where('tahun_kamus', $targetYear)->count();
        if ($existing > 0) {
            throw new \RuntimeException(
                "Tahun {$targetYear} sudah punya {$existing} item. Hapus dulu atau pilih tahun lain."
            );
        }

        DB::beginTransaction();
        try {
            $mapId = [];
            $cloned = 0;

            // Pass 1: clone semua item (id_item_induk null dulu)
            foreach ($items as $source) {
                $new = $source->replicate(['created_at', 'updated_at']);
                $new->tahun_kamus        = $targetYear;
                $new->status_perubahan   = 'TETAP';
                $new->id_item_induk      = null;
                $new->kode_konsep        = $source->kode_konsep;
                $new->save();

                $mapId[$source->id] = $new->id;
                $cloned++;
            }

            // Pass 2: pasang id_item_induk
            foreach ($items as $source) {
                if (isset($mapId[$source->id])) {
                    ItemKamusUsulan::where('id', $mapId[$source->id])
                        ->update(['id_item_induk' => $source->id]);
                }
            }

            // Copy embedding via raw SQL (hindari masalah cast pgvector)
            $copiedEmbedding = 0;
            if (Schema::hasColumn('item_kamus_usulan', 'embedding_vector')) {
                $copiedEmbedding = DB::update("
                    UPDATE item_kamus_usulan t
                    SET embedding_vector    = s.embedding_vector,
                        embedding_updated_at = s.embedding_updated_at,
                        embedding_model     = s.embedding_model
                    FROM item_kamus_usulan s
                    WHERE t.tahun_kamus = ?
                      AND t.id_item_induk = s.id
                      AND s.embedding_vector IS NOT NULL
                ", [$targetYear]);
            }

            // Pastikan entri kamus_tahun ada dengan status DRAFT
            KamusTahun::updateOrCreate(
                ['tahun_kamus' => $targetYear],
                ['status' => StatusKamusTahun::DRAFT->value],
            );

            DB::commit();

            return [
                'cloned'    => $cloned,
                'embedded'  => $copiedEmbedding,
                'source'    => $sourceYear,
                'target'    => $targetYear,
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function open(int $tahun, User $user): KamusTahun
    {
        $kamus = KamusTahun::firstOrCreate(
            ['tahun_kamus' => $tahun],
            ['status' => StatusKamusTahun::DRAFT->value],
        );

        if ($kamus->status === StatusKamusTahun::OPEN) {
            throw new \RuntimeException("Kamus tahun {$tahun} sudah berstatus OPEN.");
        }

        $jumlah = ItemKamusUsulan::where('tahun_kamus', $tahun)->where('aktif', true)->count();
        if ($jumlah === 0) {
            throw new \RuntimeException("Tidak bisa buka kamus {$tahun} karena belum ada item aktif.");
        }

        $kamus->forceFill([
            'status'       => StatusKamusTahun::OPEN->value,
            'dibuka_oleh'  => $user->id,
            'dibuka_pada'  => now(),
            'ditutup_oleh' => null,
            'ditutup_pada' => null,
        ])->save();

        return $kamus;
    }

    public function close(int $tahun, User $user): KamusTahun
    {
        $kamus = KamusTahun::where('tahun_kamus', $tahun)->firstOrFail();

        if ($kamus->status === StatusKamusTahun::CLOSED) {
            throw new \RuntimeException("Kamus tahun {$tahun} sudah berstatus CLOSED.");
        }

        $kamus->forceFill([
            'status'       => StatusKamusTahun::CLOSED->value,
            'ditutup_oleh' => $user->id,
            'ditutup_pada' => now(),
        ])->save();

        return $kamus;
    }

    /**
     * Semua versi item berdasarkan kode_konsep (lintas tahun).
     */
    public function timeline(ItemKamusUsulan $item): Collection
    {
        if (! $item->kode_konsep) {
            return collect([$item]);
        }

        return ItemKamusUsulan::withoutGlobalScopes()
            ->with('kategori')
            ->where('tenant_id', $item->tenant_id)
            ->where('kode_konsep', $item->kode_konsep)
            ->orderBy('tahun_kamus')
            ->get();
    }

    /**
     * Apakah tahun ini bisa diubah (tambah/edit item)?
     * Tahun CLOSED = readonly. Tahun DRAFT/OPEN = boleh diubah.
     */
    public function tahunBisaDiubah(int $tahun): bool
    {
        $kamus = KamusTahun::where('tahun_kamus', $tahun)->first();

        if (! $kamus) {
            return true; // belum ada entri = anggap DRAFT
        }

        return $kamus->status !== StatusKamusTahun::CLOSED;
    }
}