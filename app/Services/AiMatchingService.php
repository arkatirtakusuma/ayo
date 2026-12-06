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
     * Rekomendasi kamus (Tahap 1: Vector Search).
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
                "SELECT i.id, i.id_kategori_item, i.kode, i.nama_item, i.keywords, i.definisi_operasional, k.nama_kategori,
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
     */
    public function generateInsight(string $prompt): string
    {
        $apiKey = config('services.gemini.api_key');
        if (empty($apiKey)) {
            Log::warning('generateInsight: GEMINI_API_KEY kosong di config.');
            return '';
        }

        $model = config('services.gemini.chat_model', 'gemini-flash-lite-latest');

        try {
            $response = Http::timeout(30)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                    'contents' => [[
                        'parts' => [['text' => $prompt]],
                    ]],
                    'generationConfig' => [
                        'temperature' => 0.4,
                        'maxOutputTokens' => 800,
                        'responseMimeType' => 'application/json',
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
        $keywords = strip_tags($item->keywords ?? ''); // <-- TAMBAHKAN INI

        // Gabungkan keyword ke dalam teks
        $teks = trim("{$namaItem} {$kategori} {$definisi} {$syarat} Keywords: {$keywords}");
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

    /**
     * Tahap 2: Reranking menggunakan LLM Gemini.
     * Memilih Top 3 terbaik dari kandidat berdasarkan pemahaman konteks.
     */
    public function rerankDenganLLM(string $teksWarga, Collection $kandidatKamus): Collection
    {
        if ($kandidatKamus->isEmpty()) return $kandidatKamus;

        $apiKey = config('services.gemini.api_key');
        if (empty($apiKey)) {
            Log::warning('Rerank LLM: API Key kosong, fallback ke Vector Search.');
            return $kandidatKamus;
        }

        // Ambil nama model dari config
        $model = config('services.gemini.chat_model', 'gemini-flash-lite-latest');

        // 1. Susun daftar kandidat untuk Prompt
        $daftarKandidat = "";
        foreach ($kandidatKamus as $index => $item) {
            $no = $index + 1;
            // Potong definisi jadi 80 karakter saja agar prompt lebih ringan
            $definisiSingkat = substr(strip_tags($item->definisi_operasional ?? ''), 0, 80);
            $daftarKandidat .= "ID: {$item->id} | Nama: {$item->nama_item} | Keyword: {$item->keywords} | Definisi: {$definisiSingkat}...\n";
        }

        // 2. Susun Prompt
        $prompt = "Kamu adalah Sistem Pendukung Keputusan dan Ahli Perencanaan Pembangunan Daerah yang sangat teliti.\n";
        $prompt .= "Tugasmu adalah mencocokkan 'Teks Usulan Warga' (yang ditulis dalam bahasa sehari-hari, bahasa lokal, tidak formal, atau mengandung sinonim) dengan daftar 'Kandidat Kamus Usulan' yang diberikan.\n\n";

        $prompt .= "Teks Usulan Warga: \"" . strip_tags($teksWarga) . "\"\n\n";
        $prompt .= "Berikut adalah daftar kandidat program dari database beserta keywords lengkapnya:\n" . $daftarKandidat . "\n\n";

        $prompt .= "PANDUAN PENILAIAN SKOR (Skor 0 - 100):\n";
        $prompt .= "1. Skor 85 - 100 (Sangat Relevan / Kecocokan Tinggi):\n";
        $prompt .= "   - Inti aktivitas, objek bantuan, atau masalah yang dikeluhkan warga SAMA PERSIS atau bersinonim kuat dengan 'nama_item' atau 'keywords' kandidat.\n";
        $prompt .= "   - Contoh: Warga bilang 'benerin got mampet' maka cocok dengan 'Pemeliharaan Saluran Air Hujan (SAH) / Drainase' atau 'Pemeliharaan Sistem Drainase Perkotaan'.\n";
        $prompt .= "   - Berikan skor di atas 80 jika syarat, tujuan, dan sasaran kegiatan benar-benar sejalan.\n";

        $prompt .= "2. Skor 50 - 79 (Cukup Relevan / Kemiripan Konteks):\n";
        $prompt .= "   - Masih berada dalam satu kategori atau rumpun masalah yang sama, tetapi cakupan atau medianya agak berbeda.\n";

        $prompt .= "3. Skor 0 - 49 (Tidak Relevan):\n";
        $prompt .= "   - Kandidat sama sekali tidak berhubungan dengan maksud usulan warga.\n\n";

        $prompt .= "ATURAN UTAMA:\n";
        $prompt .= "- Lakukan analisis semantik secara mendalam terhadap maksud/tujuan warga, bukan sekadar mencocokkan kata perkata.\n";
        $prompt .= "- Kembalikan HANYA format JSON array murni tanpa blok markdown, dengan struktur contoh berikut:\n";
        $prompt .= "[{\"id\": 12, \"skor\": 92, \"alasan\": \"Singkat alasan kecocokan\"}, {\"id\": 4, \"skor\": 65, \"alasan\": \"...\"}]\n";
        $prompt .= "Urutkan hasil dari skor tertinggi ke terendah.\n";
        $prompt .= "PENTING: Kolom 'keywords' adalah kunci utama pencarian. Jika warga menyebut kata yang ada di keywords (misal: stunting, got, talud), maka kandidat tersebut MUTLAK mendapat skor 90-100.\n";

        try {
            // 3. Panggil Gemini API (Naikkan timeout ke 60 detik)
            $response = Http::timeout(60)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => [
                        'temperature' => 0.1, // Rendah agar jawaban konsisten
                        'responseMimeType' => 'application/json', // Paksa output JSON
                    ],
                ]);

            if (! $response->successful()) {
                Log::warning('Rerank LLM HTTP ' . $response->status() . ': ' . substr($response->body(), 0, 300));
                return $kandidatKamus;
            }

            $json = $response->json();
            $textResponse = $json['candidates'][0]['content']['parts'][0]['text'] ?? null;
            
            if (!$textResponse) {
                Log::warning('Rerank LLM: Respons kosong dari Gemini.');
                return $kandidatKamus;
            }

            // =========================================================
            // PEMBERSIHAN FORMAT MARKDOWN (KUNCI PERBAIKAN)
            // =========================================================
            $textResponse = preg_replace('/```json/i', '', $textResponse);
            $textResponse = preg_replace('/```/', '', $textResponse);
            $textResponse = trim($textResponse);

            // 5. Parse hasil JSON
            $hasilLLM = json_decode($textResponse, true);
            
            if (!is_array($hasilLLM)) {
                Log::error('Rerank LLM: Gagal decode JSON. Respons: ' . substr($textResponse, 0, 300));
                return $kandidatKamus;
            }

            // 6. Update skor similarity berdasarkan hasil LLM
            $hasilRerank = collect();
            foreach ($hasilLLM as $h) {
                $item = $kandidatKamus->firstWhere('id', $h['id'] ?? 0);
                if ($item) {
                    $item->similarity = ($h['skor'] ?? 0) / 100;
                    $item->alasan_ai = $h['alasan'] ?? null; 
                    $hasilRerank->push($item);
                }
            }

            return $hasilRerank->sortByDesc('similarity')->values();

        } catch (\Throwable $e) {
            Log::error('Rerank LLM Exception: ' . $e->getMessage());
            return $kandidatKamus; // Fallback jika error
        }
    }

    /**
     * Menganalisis kualitas teks konsep kampung dan keselarasannya dengan tema kelurahan.
     */
    public function analisisKualitasKonsepKampung(\App\Models\KonsepKampung $kampung, string $temaKelurahan): void
    {
        $teksKampung = strip_tags($kampung->konsep_pembangunan ?? '');
        
        // Jika kosong, beri skor 0 langsung
        if (strlen(trim($teksKampung)) < 20) {
            $kampung->update([
                'ai_skor_kualitas' => 0,
                'ai_skor_keselarasan' => 0,
                'ai_catatan' => 'Teks konsep pembangunan kosong atau terlalu pendek (kurang dari 20 karakter).',
                'ai_dianalisis_pada' => now(),
            ]);
            return;
        }

        $apiKey = config('services.gemini.api_key');
        $model = config('services.gemini.chat_model', 'gemini-flash-lite-latest');
        
        if (empty($apiKey)) {
            \Log::warning('Analisis Konsep Kampung: API Key kosong.');
            return;
        }

        $prompt = "Kamu adalah ahli perencanaan pembangunan daerah. Tugasmu menilai kualitas dokumen usulan tingkat kampung.\n\n";
        $prompt .= "Tema Utama ' . label_kelurahan() . ': \"" . strip_tags($temaKelurahan) . "\"\n";
        $prompt .= "Konsep Pembangunan ' . label_kampung() . ': \"{$teksKampung}\"\n";
        $prompt .= "Lokasi Prioritas ' . label_kampung() . ': \"" . strip_tags($kampung->lokasi_prioritas ?? '-') . "\"\n\n";
        
        $prompt .= "Berikan penilaian dalam format JSON murni:\n";
        $prompt .= "{\n";
        $prompt .= "  \"skor_kualitas\": (0-100, nilai seberapa detail, spesifik, dan masuk akal isian kampung. Beri <50 jika asal-asalan atau terlalu singkat),\n";
        $prompt .= "  \"skor_keselarasan\": (0-100, nilai seberapa nyambung konsep kampung dengan tema kelurahan. Beri <50 jika sama sekali beda arah),\n";
        $prompt .= "  \"catatan\": \"Alasan singkat (maks 15 kata) kenapa diberi skor tersebut\"\n";
        $prompt .= "}\n";
        $prompt .= "JANGAN tambahkan teks lain selain JSON.";

        try {
            $response = \Illuminate\Support\Facades\Http::timeout(30)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                    'contents' => [['parts' => [['text' => $prompt]]]],
                    'generationConfig' => [
                        'temperature' => 0.1,
                        'responseMimeType' => 'application/json',
                    ],
                ]);

            if (!$response->successful()) return;

            $textResponse = $response->json()['candidates'][0]['content']['parts'][0]['text'] ?? null;
            if (!$textResponse) return;

            // Bersihkan markdown
            $textResponse = preg_replace('/```json/i', '', $textResponse);
            $textResponse = preg_replace('/```/', '', $textResponse);
            $data = json_decode(trim($textResponse), true);

            if (isset($data['skor_kualitas'])) {
                $kampung->update([
                    'ai_skor_kualitas' => (int) $data['skor_kualitas'],
                    'ai_skor_keselarasan' => (int) ($data['skor_keselarasan'] ?? 0),
                    'ai_catatan' => $data['catatan'] ?? '-',
                    'ai_dianalisis_pada' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            \Log::error('Gagal analisis konsep kampung ID ' . $kampung->id . ': ' . $e->getMessage());
        }
    }

    public function analisisSasaranUsulan(\App\Models\Usulan $usulan, \Illuminate\Support\Collection $sasaranList): void
    {
        if ($usulan->ai_sasaran_id) return;

        $daftarSasaran = "";
        foreach ($sasaranList as $s) {
            $daftarSasaran .= "ID: {$s->id} | Sasaran: {$s->nama} | Keyword: {$s->keywords}\n";
        }

        $prompt = "Cocokkan teks usulan warga ke salah satu Sasaran RPJMD berikut:\n";
        $prompt .= "Teks Usulan: \"" . strip_tags($usulan->permasalahan) . "\"\n\n";
        $prompt .= "Daftar Sasaran:\n{$daftarSasaran}\n";
        $prompt .= "Kembalikan HANYA format JSON: {\"id_sasaran\": 3, \"skor\": 90}";

        try {
            $response = $this->generateInsight($prompt);
            $responseClean = preg_replace('/```json/i', '', $response);
            $responseClean = preg_replace('/```/', '', $responseClean);
            
            $idSasaran = null; $skor = 80;
            if (preg_match('/"id_sasaran"\s*:\s*(\d+)/', $responseClean, $matches)) $idSasaran = (int) $matches[1];
            if (preg_match('/"skor"\s*:\s*(\d+)/', $responseClean, $matches)) $skor = (int) $matches[1];

            if ($idSasaran) {
                $usulan->update([
                    'ai_sasaran_id' => $idSasaran,
                    'ai_skor_sasaran' => $skor,
                    'ai_dianalisis_pada' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            \Log::error('Gagal analisis sasaran usulan ID ' . $usulan->id . ': ' . $e->getMessage());
        }
    }

    public function analisisSasaranKonsepKelurahan(\App\Models\KonsepKelurahan $konsep, \Illuminate\Support\Collection $sasaranList): void
    {
        $teksKelurahan = strip_tags($konsep->tema_utama ?? '');
        if (strlen(trim($teksKelurahan)) < 10) {
            $konsep->update(['ai_skor_sasaran' => 0, 'ai_dianalisis_pada' => now()]);
            return;
        }

        $daftarSasaran = "";
        foreach ($sasaranList as $s) {
            $daftarSasaran .= "ID: {$s->id} | Sasaran: {$s->nama} | Keyword: {$s->keywords}\n";
        }

        $prompt = "Cocokkan Tema Utama ' . label_kelurahan() . ' ini ke salah satu Sasaran RPJMD berikut:\n";
        $prompt .= "Tema Kelurahan: \"{$teksKelurahan}\"\n\n";
        $prompt .= "Daftar Sasaran:\n{$daftarSasaran}\n";
        $prompt .= "Kembalikan HANYA format JSON: {\"id_sasaran\": 3, \"skor\": 90}";

        try {
            $response = $this->generateInsight($prompt);
            $responseClean = preg_replace('/```json/i', '', $response);
            $responseClean = preg_replace('/```/', '', $responseClean);
            
            $idSasaran = null; $skor = 80;
            if (preg_match('/"id_sasaran"\s*:\s*(\d+)/', $responseClean, $matches)) $idSasaran = (int) $matches[1];
            if (preg_match('/"skor"\s*:\s*(\d+)/', $responseClean, $matches)) $skor = (int) $matches[1];

            if ($idSasaran) {
                $konsep->update([
                    'ai_sasaran_id' => $idSasaran,
                    'ai_skor_sasaran' => $skor,
                    'ai_dianalisis_pada' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            \Log::error('Gagal analisis sasaran kelurahan ID ' . $konsep->id . ': ' . $e->getMessage());
        }
    }

    public function modelName(): string
    {
        return $this->embedding->modelName();
    }

    /**
     * Analisis Sektoral menggunakan Gemini (Fase 5)
     */
    public function analisisSektoral(string $prompt): string
    {
        $apiKey = config('services.gemini.api_key');
        if (empty($apiKey)) {
            Log::warning('analisisSektoral: GEMINI_API_KEY kosong di config.');
            return '';
        }

        $model = config('services.gemini.chat_model', 'gemini-flash-lite-latest');
        $maxRetries = 3;
        $attempt = 0;

        while ($attempt < $maxRetries) {
            $attempt++;
            try {
                $response = Http::timeout(90)
                    ->withHeaders(['Content-Type' => 'application/json'])
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                        'contents' => [[
                            'parts' => [['text' => $prompt]],
                        ]],
                        'generationConfig' => [
                            'temperature' => 0.3,
                            'maxOutputTokens' => 4000,
                            'responseMimeType' => 'application/json',
                        ],
                    ]);

                // Jika sukses, langsung kembalikan
                if ($response->successful()) {
                    $json = $response->json();
                    $teks = $json['candidates'][0]['content']['parts'][0]['text'] ?? null;
                    return $teks ? trim($teks) : '';
                }

                // Jika 503 (Server sibuk) atau 429 (Rate limit), coba lagi
                if (in_array($response->status(), [503, 429, 500])) {
                    Log::warning("analisisSektoral attempt {$attempt}: HTTP " . $response->status() . ". Retrying in " . (2 * $attempt) . "s...");
                    sleep(2 * $attempt); // Exponential backoff: 2s, 4s, 6s
                    continue;
                }

                // Error lain yang tidak bisa di-retry (401, 400, dll)
                Log::warning('analisisSektoral HTTP ' . $response->status() . ': ' . substr($response->body(), 0, 300));
                return '';

            } catch (\Throwable $e) {
                Log::warning("analisisSektoral attempt {$attempt} exception: " . $e->getMessage());
                if ($attempt >= $maxRetries) {
                    return '';
                }
                sleep(2 * $attempt);
            }
        }

        Log::error("analisisSektoral: Gagal setelah {$maxRetries} percobaan.");
        return '';
    }
}