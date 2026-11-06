<?php

namespace App\Services;

use App\Models\ItemKamusUsulan;
use App\Models\Usulan;
use App\Models\UsulanRekomendasiAi;
use App\Models\KonsepKelurahan;
use App\Models\EvaluasiRelevansi;
use App\Services\Embedding\EmbeddingProvider;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AiMatchingService
{
    public function __construct(
        private EmbeddingProvider $embedding,
    ) {}

    /**
     * Fungsi yang sudah ada (Rekomendasi Kamus)
     */
    public function cariTopN(string $teksBebas, int $tahunKamus, int $n = 3): Collection
    {
        // ... (BIARKAN SAMA SEPERTI ASLINYA) ...
        $tenantId = app()->bound('tenant') ? app('tenant')->id : null;
        if (! $tenantId) {
            throw new \RuntimeException('Tenant tidak ter-bind.');
        }

        $vec = $this->embedding->embed($teksBebas);
        $vecStr = '[' . implode(',', $vec) . ']';

        try {
            $hasil = DB::select(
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
            Log::error('AI Matching SQL Error: ' . $e->getMessage());
            return collect([]);
        }
    }

    /**
     * Fungsi yang sudah ada (Rekomendasi Kamus)
     */
    public function rekomendasikanUntukUsulan(Usulan $usulan, int $n = 3): Collection
    {
        // ... (BIARKAN SAMA SEPERTI ASLINYA) ...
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

    /**
     * Fungsi yang sudah ada
     */
    public function pilihRekomendasi(Usulan $usulan, int $idItemKamus): UsulanRekomendasiAi
    {
        // ... (BIARKAN SAMA SEPERTI ASLINYA) ...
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

    /**
     * Fungsi yang sudah ada
     */
    public function embedItem(ItemKamusUsulan $item): void
    {
        // ... (BIARKAN SAMA SEPERTI ASLINYA) ...
        $namaItem = strip_tags($item->nama_item ?? '');
        $kategori = strip_tags($item->kategori?->nama_kategori ?? '');
        $definisi = strip_tags($item->definisi_operasional ?? '');
        $syarat = strip_tags($item->syarat_ketentuan ?? '');

        $teks = trim("{$namaItem} {$kategori} {$definisi} {$syarat}");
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

    /**
     * Fungsi yang sudah ada
     */
    public function embedSemuaKamus(int $tahunKamus, bool $reembed = false): array
    {
        // ... (BIARKAN SAMA SEPERTI ASLINYA) ...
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

    /**
     * Fungsi yang sudah ada
     */
    public function modelName(): string
    {
        return $this->embedding->modelName();
    }

    // =========================================================================
    // FITUR BARU: EVALUASI RELEVANSI FORM 1 vs FORM 2
    // =========================================================================

    /**
     * Membuat embedding untuk Form 1 (Konsep Kelurahan)
     */
    public function generateEmbeddingKonsep(KonsepKelurahan $konsep): void
    {
        // Bersihkan HTML (Quill) dan gabungkan teks
        $tema = strip_tags($konsep->tema_utama ?? '');
        $lokasi = strip_tags($konsep->lokasi_prioritas_utama ?? '');
        
        $teksLengkap = "Tema Pembangunan: {$tema}. Lokasi Prioritas: {$lokasi}";
        $teksLengkap = substr(trim($teksLengkap), 0, 8000);

        $vec = $this->embedding->embed($teksLengkap);
        $vecStr = '[' . implode(',', $vec) . ']';

        DB::statement(
            'UPDATE konsep_kelurahan SET embedding_vector = ?::vector WHERE id = ?',
            [$vecStr, $konsep->id]
        );
    }

    /**
     * Menghitung skor relevansi Form 1 vs Form 2 untuk satu kelurahan.
     * Bisa dijalankan berulang kali (meng-generate ulang).
     */
    public function hitungRelevansiPerKelurahan(KonsepKelurahan $konsep): array
    {
        // 1. Pastikan Konsep sudah punya embedding
        if (empty($konsep->embedding_vector)) {
            $this->generateEmbeddingKonsep($konsep);
            $konsep->refresh();
        }

        // 2. Ambil semua usulan di kelurahan ini yang punya embedding
        $usulans = Usulan::where('id_wilayah', $konsep->id_wilayah)
            ->where('tahun_siklus', $konsep->tahun_siklus)
            ->whereNotNull('embedding_vector')
            ->get();

        $berhasil = 0;
        $gagal = 0;

        foreach ($usulans as $usulan) {
            try {
                // 3. Hitung Cosine Similarity menggunakan pgvector
                $result = DB::selectOne("
                    SELECT 1 - (embedding_vector <=> ?::vector) as similarity 
                    FROM konsep_kelurahan 
                    WHERE id = ?
                ", [
                    $usulan->embedding_vector, // Vektor Usulan (Form 2)
                    $konsep->id                // ID Konsep (Form 1)
                ]);

                $skor = round($result->similarity * 100, 2);

                // 4. Tentukan Kategori
                $kategori = 'KURANG';
                if ($skor >= 80) $kategori = 'SANGAT_RELEVAN';
                elseif ($skor >= 50) $kategori = 'CUKUP';

                // 5. Simpan (updateOrCreate agar tidak duplikat saat di-generate ulang)
                EvaluasiRelevansi::updateOrCreate(
                    ['id_usulan' => $usulan->id], // Kunci unik
                    [
                        'id_konsep_kelurahan' => $konsep->id,
                        'skor_relevansi' => $skor,
                        'kategori' => $kategori,
                    ]
                );
                $berhasil++;
            } catch (\Throwable $e) {
                $gagal++;
                Log::error("Gagal hitung relevansi usulan ID {$usulan->id}: " . $e->getMessage());
            }
        }

        return [
            'total' => $usulans->count(),
            'berhasil' => $berhasil,
            'gagal' => $gagal,
        ];
    }

    /**
     * Membuat embedding untuk Usulan (Form 2)
     */
    public function embedUsulan(Usulan $usulan): void
    {
        $permasalahan = strip_tags($usulan->permasalahan ?? '');
        $manfaat = strip_tags($usulan->manfaat ?? '');
        
        $teksLengkap = "Permasalahan: {$permasalahan}. Manfaat: {$manfaat}";
        $teksLengkap = substr(trim($teksLengkap), 0, 8000);

        $vec = $this->embedding->embed($teksLengkap);
        $vecStr = '[' . implode(',', $vec) . ']';

        DB::statement(
            'UPDATE usulan SET embedding_vector = ?::vector, embedding_model = ?, embedding_updated_at = ? WHERE id = ?',
            [$vecStr, $this->embedding->modelName(), now(), $usulan->id]
        );
    }
}