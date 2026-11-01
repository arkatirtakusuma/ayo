<?php

namespace App\Services;

use App\Models\ItemKamusUsulan;
use App\Models\Usulan;
use App\Models\UsulanRekomendasiAi;
use App\Services\Embedding\EmbeddingProvider;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AiMatchingService
{
    public function __construct(
        private EmbeddingProvider $embedding,
    ) {}

    public function cariTopN(string $teksBebas, int $tahunKamus, int $n = 3): Collection
    {
        $tenantId = app()->bound('tenant') ? app('tenant')->id : null;
        if (! $tenantId) {
            throw new \RuntimeException('Tenant tidak ter-bind.');
        }

        $vec = $this->embedding->embed($teksBebas);
        $vecStr = '[' . implode(',', $vec) . ']';

        try {
            $hasil = DB::select(
                // PERBAIKAN 1: Ubah i.kode_ayo menjadi i.kode
                "SELECT i.id, i.id_kategori_item, i.kode, i.nama_item, k.nama_kategori,
                    1 - (i.embedding_vector <=> ?::vector) AS similarity
                 FROM item_kamus_usulan i
                 LEFT JOIN kategori_item k ON k.id = i.id_kategori_item
                 WHERE i.tenant_id = ?
                   AND i.tahun_kamus = ?
                   AND i.aktif = TRUE
                   AND i.embedding_vector IS NOT NULL
                 ORDER BY i.embedding_vector <=> ?::vector
                 LIMIT ?",
                [$vecStr, $tenantId, $tahunKamus, $vecStr, $n]
            );

            return collect($hasil);
        } catch (\Throwable $e) {
            // Log error agar jika ada masalah SQL, kita bisa tahu dari laravel.log
            Log::error('AI Matching SQL Error: ' . $e->getMessage());
            return collect([]);
        }
    }

    public function rekomendasikanUntukUsulan(Usulan $usulan, int $n = 3): Collection
    {
        if (empty($usulan->permasalahan)) {
            throw new \InvalidArgumentException('Usulan belum memiliki permasalahan.');
        }

        $hasil = $this->cariTopN(
            $usulan->permasalahan . ' ' . ($usulan->manfaat ?? ''),
            $usulan->tahun_siklus,
            $n,
        );

        UsulanRekomendasiAi::where('id_usulan', $usulan->id)->delete();

        $urutan = 1;
        foreach ($hasil as $row) {
            UsulanRekomendasiAi::create([
                'id_usulan' => $usulan->id,
                'id_item_kamus' => $row->id,
                'skor_kecocokan' => round($row->similarity, 4),
                'urutan' => $urutan++,
                'dipilih' => false,
            ]);
        }

        return $usulan->fresh()->rekomendasiAi;
    }

    public function pilihRekomendasi(Usulan $usulan, int $idItemKamus): UsulanRekomendasiAi
    {
        return DB::transaction(function () use ($usulan, $idItemKamus) {
            UsulanRekomendasiAi::where('id_usulan', $usulan->id)->update(['dipilih' => false]);

            $dipilih = UsulanRekomendasiAi::where('id_usulan', $usulan->id)
                ->where('id_item_kamus', $idItemKamus)
                ->first();

            if (! $dipilih) {
                throw new \InvalidArgumentException('Item tidak ada dalam rekomendasi usulan.');
            }

            $dipilih->forceFill(['dipilih' => true])->save();

            $item = ItemKamusUsulan::findOrFail($idItemKamus);
            $usulan->forceFill([
                'id_item_kamus' => $item->id,
                'id_kategori_item' => $item->id_kategori_item,
            ])->save();

            return $dipilih->fresh();
        });
    }

    public function embedItem(ItemKamusUsulan $item): void
    {
        // PERBAIKAN 2: Bersihkan HTML tag dari WYSIWYG menggunakan strip_tags()
        $namaItem = strip_tags($item->nama_item ?? '');
        $kategori = strip_tags($item->kategori?->nama_kategori ?? '');
        $definisi = strip_tags($item->definisi_operasional ?? '');
        $syarat = strip_tags($item->syarat_ketentuan ?? '');

        // Gabungkan semua teks yang relevan untuk mendapatkan vektor yang akurat
        $teks = trim("{$namaItem} {$kategori} {$definisi} {$syarat}");
        
        // Maksimal 8192 karakter (batas aman untuk sebagian besar model embedding)
        $teks = substr($teks, 0, 8000);

        $vec = $this->embedding->embed($teks);
        $vecStr = '[' . implode(',', $vec) . ']';

        DB::statement(
            'UPDATE item_kamus_usulan
             SET embedding_vector = ?::vector,
                 embedding_model = ?,
                 embedding_updated_at = ?
             WHERE id = ?',
            [$vecStr, $this->embedding->modelName(), now(), $item->id]
        );
    }

    public function embedSemuaKamus(int $tahunKamus, bool $reembed = false): array
    {
        $modelAktif = $this->embedding->modelName();

        $query = ItemKamusUsulan::where('tahun_kamus', $tahunKamus)
            ->where('aktif', true)
            ->with('kategori');

        if (! $reembed) {
            $query->where(function ($q) use ($modelAktif) {
                $q->whereNull('embedding_vector')
                  ->orWhere('embedding_model', '!=', $modelAktif)
                  ->orWhereNull('embedding_model');
            });
        }

        $items = $query->get();
        $berhasil = 0;
        $gagal = 0;
        $errors = [];

        foreach ($items as $item) {
            try {
                $this->embedItem($item);
                $berhasil++;
            } catch (\Throwable $e) {
                $gagal++;
                $errors[$item->id] = $e->getMessage();
                Log::error("Gagal embed item ID {$item->id}: " . $e->getMessage());
            }
        }

        return [
            'model' => $modelAktif,
            'total' => $items->count(),
            'berhasil' => $berhasil,
            'gagal' => $gagal,
            'errors' => $errors,
        ];
    }

    public function modelName(): string
    {
        return $this->embedding->modelName();
    }
}