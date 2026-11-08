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
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiMatchingService
{
    public function __construct(
        private EmbeddingProvider $embedding,
    ) {}

    /**
     * Rekomendasi kamus (fungsi lama).
     */
    public function cariTopN(string $teksBebas, int $tahunKamus, int $n = 3): Collection
    {
        $tenantId = app()->bound('tenant') ? app('tenant')->id : null;
        if (! $tenantId) {
            throw new \RuntimeException('Tenant tidak ter-bind.');
        }

        // Trik Prompting: Beri konteks agar AI memahami ini "usulan warga"
        $teksDenganKonteks = "Deskripsi masalah dan usulan pembangunan warga: " . $teksBebas;

        $vec = $this->embedding->embed($teksDenganKonteks);
        $vecStr = '[' . implode(',', $vec) . ']';

        try {
            // Naikkan limit pengambilan (misal n=20) agar filter threshold di controller lebih leluasa
            $limit = max($n, 20); 
            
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
                [$vecStr, $tenantId, $tahunKamus, $vecStr, $limit]
            );

            return collect($hasil);
        } catch (\Throwable $e) {
            Log::error('AI Matching SQL Error: ' . $e->getMessage());
            return collect([]);
        }
    }

    // =========================================================================
    // FITUR: EVALUASI RELEVANSI FORM 1 vs FORM 2
    // =========================================================================

    public function generateEmbeddingKonsep(KonsepKelurahan $konsep): void
    {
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

    public function hitungRelevansiPerKelurahan(KonsepKelurahan $konsep): array
    {
        if (empty($konsep->embedding_vector)) {
            $this->generateEmbeddingKonsep($konsep);
            $konsep->refresh();
        }

        $usulans = Usulan::where('id_wilayah', $konsep->id_wilayah)
            ->where('tahun_siklus', $konsep->tahun_siklus)
            ->whereNotNull('embedding_vector')
            ->get();

        $berhasil = 0;
        $gagal = 0;

        foreach ($usulans as $usulan) {
            try {
                $result = DB::selectOne("
                    SELECT 1 - (embedding_vector <=> ?::vector) as similarity
                    FROM konsep_kelurahan
                    WHERE id = ?
                ", [
                    $usulan->embedding_vector,
                    $konsep->id,
                ]);

                $skor = round($result->similarity * 100, 2);

                $kategori = 'KURANG';
                if ($skor >= 80) $kategori = 'SANGAT_RELEVAN';
                elseif ($skor >= 50) $kategori = 'CUKUP';

                EvaluasiRelevansi::updateOrCreate(
                    ['id_usulan' => $usulan->id],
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

    /**
     * Generate insight AI via Gemini (untuk Perbandingan Periode).
     *
     * PENTING:
     * - Pakai config('services.gemini.api_key'), BUKAN env() langsung
     *   (env() return null setelah `php artisan config:cache`).
     * - Pakai Http facade dengan timeout, bukan curl manual.
     * - Return string kosong '' kalau gagal → controller anggap null.
     */
    public function generateInsight(string $prompt): string
    {
        $apiKey = config('services.gemini.api_key');
        if (empty($apiKey)) {
            Log::warning('generateInsight: GEMINI_API_KEY kosong di config.');
            return '';
        }

        try {
            $response = Http::timeout(30)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post("https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key={$apiKey}", [
                    'contents' => [[
                        'parts' => [['text' => $prompt]],
                    ]],
                    'generationConfig' => [
                        'temperature' => 0.4,
                        'maxOutputTokens' => 800,
                    ],
                ]);

            if (! $response->successful()) {
                Log::warning('generateInsight HTTP ' . $response->status() . ': ' . substr($response->body(), 0, 300));
                return '';
            }

            $json = $response->json();
            $teks = $json['candidates'][0]['content']['parts'][0]['text'] ?? null;

            return $teks ? trim($teks) : '';
        } catch (\Throwable $e) {
            Log::warning('generateInsight exception: ' . $e->getMessage());
            return '';
        }
    }

    /**
     * Embedding satu item kamus.
     */
    public function embedItem(ItemKamusUsulan $item): void
    {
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
     * Batch embedding kamus.
     */
    public function embedSemuaKamus(int $tahunKamus, bool $reembed = false): array
    {
        $modelAktif = $this->embedding->modelName();

        $query = ItemKamusUsulan::where('tahun_kamus', $tahunKamus)
            ->where('aktif', true)
            ->with('kategori');

        // Jika $reembed = false, HANYA ambil yang kosong atau beda model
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
            $success = false;
            $attempts = 0;
            $maxAttempts = 2; // 1 kali normal, 1 kali retry jika gagal

            while (! $success && $attempts < $maxAttempts) {
                try {
                    $this->embedItem($item);
                    $success = true;
                    $berhasil++;
                    
                    // ✅ Jeda 1 detik agar aman dari Rate Limit Google
                    usleep(1000000); 
                } catch (\Throwable $e) {
                    $attempts++;
                    
                    if ($attempts >= $maxAttempts) {
                        $gagal++;
                        $errors[$item->id] = $e->getMessage();
                        Log::error("Gagal embed item ID {$item->id} setelah {$maxAttempts} percobaan: " . $e->getMessage());
                    } else {
                        // Jeda 2 detik sebelum mencoba ulang (Retry)
                        sleep(2);
                    }
                }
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