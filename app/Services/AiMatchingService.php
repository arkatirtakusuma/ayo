<?php

namespace App\Services;

use App\Models\ItemKamusUsulan;
use App\Models\Usulan;
use App\Models\KonsepKelurahan;
use App\Models\EvaluasiRelevansi;
use App\Models\PengaturanUmum;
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

    // =========================================================================
    // HELPER: TENANT & PROVIDER AI
    // =========================================================================

    private function getTenantId(): ?int
    {
        return app()->bound('tenant') ? app('tenant')->id : (auth()->check() ? auth()->user()->tenant_id : null);
    }

    /**
     * Memanggil AI Provider sesuai pengaturan tenant.
     * Mendukung: Gemini, OpenAI, DeepSeek.
     */
    private function callAiProvider(string $prompt, int $maxTokens = 1500): string
    {
        $tenantId = $this->getTenantId();
        $provider = PengaturanUmum::getAiProvider($tenantId);

        // --- STRICT BLOCKING: Cek Ketersediaan API Key ---
        if ($provider === 'gemini') {
            $apiKey = PengaturanUmum::getGeminiApiKey($tenantId);
            $model = PengaturanUmum::getGeminiChatModel($tenantId);
            if (empty($apiKey)) throw new \Exception("API Key Gemini belum diatur untuk tenant ini.");
            
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";
            $payload = [
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => [
                    'temperature' => 0.3,
                    'maxOutputTokens' => $maxTokens,
                    'responseMimeType' => 'application/json',
                ],
            ];
            $headers = ['Content-Type' => 'application/json'];

        } elseif ($provider === 'openai' || $provider === 'deepseek') {
            if ($provider === 'openai') {
                $apiKey = PengaturanUmum::getOpenAiKey($tenantId);
                $model = PengaturanUmum::getOpenAiChatModel($tenantId);
                $url = 'https://api.openai.com/v1/chat/completions';
            } else {
                $apiKey = PengaturanUmum::getDeepseekKey($tenantId);
                $model = PengaturanUmum::getDeepseekChatModel($tenantId);
                $url = 'https://api.deepseek.com/v1/chat/completions';
            }

            if (empty($apiKey)) throw new \Exception("API Key " . ucfirst($provider) . " belum diatur untuk tenant ini.");

            $payload = [
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => 'Anda adalah asisten AI yang HANYA membalas dengan format JSON murni tanpa markdown.'],
                    ['role' => 'user', 'content' => $prompt]
                ],
                'temperature' => 0.3,
                'max_tokens' => $maxTokens,
                'response_format' => ['type' => 'json_object'] // Paksa JSON
            ];
            $headers = [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $apiKey
            ];

        } else {
            throw new \Exception("Provider AI ({$provider}) tidak dikenali.");
        }

        // --- EKSEKUSI REQUEST (DENGAN RETRY) ---
        $maxRetries = 3;
        $attempt = 0;

        while ($attempt < $maxRetries) {
            $attempt++;
            try {
                $response = Http::timeout(90)->withHeaders($headers)->post($url, $payload);

                if ($response->successful()) {
                    $json = $response->json();
                    if ($provider === 'gemini') {
                        return trim($json['candidates'][0]['content']['parts'][0]['text'] ?? '');
                    } else {
                        return trim($json['choices'][0]['message']['content'] ?? '');
                    }
                }

                if (in_array($response->status(), [503, 429, 500])) {
                    Log::warning("AI API ({$provider}) attempt {$attempt}: HTTP " . $response->status() . ". Retrying in " . (2 * $attempt) . "s...");
                    sleep(2 * $attempt);
                    continue;
                }

                Log::warning("AI API ({$provider}) HTTP " . $response->status() . ': ' . substr($response->body(), 0, 300));
                return '';

            } catch (\Throwable $e) {
                Log::warning("AI API ({$provider}) attempt {$attempt} exception: " . $e->getMessage());
                if ($attempt >= $maxRetries) {
                    throw new \Exception("Gagal memanggil AI: " . $e->getMessage());
                }
                sleep(2 * $attempt);
            }
        }
        return '';
    }

    // =========================================================================
    // FITUR: REKOMENDASI KAMUS (Vector Search)
    // =========================================================================

    public function cariTopN(string $teksBebas, int $tahunKamus, int $n = 3): Collection
    {
        $tenantId = $this->getTenantId();
        if (! $tenantId) throw new \RuntimeException('Tenant tidak ter-bind.');

        $teksDenganKonteks = "Deskripsi masalah dan usulan pembangunan warga: " . $teksBebas;
        $vec = $this->embedding->embed($teksDenganKonteks);
        $vecStr = '[' . implode(',', $vec) . ']';

        try {
            $limit = max($n, 20); 
            $hasil = DB::select(
                "SELECT i.id, i.id_kategori_item, i.kode, i.nama_item, i.keywords, i.definisi_operasional, k.nama_kategori,
                    1 - (i.embedding_vector <=> ?::vector) AS similarity
                 FROM item_kamus_usulan i
                 LEFT JOIN kategori_item k ON k.id = i.id_kategori_item
                 WHERE i.tenant_id = ? AND i.tahun_kamus = ? AND i.aktif = TRUE AND i.embedding_vector IS NOT NULL
                 ORDER BY i.embedding_vector <=> ?::vector LIMIT ?",
                [$vecStr, $tenantId, $tahunKamus, $vecStr, $limit]
            );
            return collect($hasil);
        } catch (\Throwable $e) {
            Log::error('AI Matching SQL Error: ' . $e->getMessage());
            return collect([]);
        }
    }

    public function generateEmbeddingKonsep(KonsepKelurahan $konsep): void
    {
        $tema = strip_tags($konsep->tema_utama ?? '');
        $lokasi = strip_tags($konsep->lokasi_prioritas_utama ?? '');
        $teksLengkap = substr(trim("Tema Pembangunan: {$tema}. Lokasi Prioritas: {$lokasi}"), 0, 8000);

        $vec = $this->embedding->embed($teksLengkap);
        $vecStr = '[' . implode(',', $vec) . ']';

        DB::statement('UPDATE konsep_kelurahan SET embedding_vector = ?::vector WHERE id = ?', [$vecStr, $konsep->id]);
    }

    public function hitungRelevansiPerKelurahan(KonsepKelurahan $konsep): array
    {
        if (empty($konsep->embedding_vector)) {
            $this->generateEmbeddingKonsep($konsep);
            $konsep->refresh();
        }

        $usulans = Usulan::where('id_wilayah', $konsep->id_wilayah)->where('tahun_siklus', $konsep->tahun_siklus)->whereNotNull('embedding_vector')->get();
        $berhasil = 0; $gagal = 0;

        foreach ($usulans as $usulan) {
            try {
                $result = DB::selectOne("SELECT 1 - (embedding_vector <=> ?::vector) as similarity FROM konsep_kelurahan WHERE id = ?", [$usulan->embedding_vector, $konsep->id]);
                $skor = round($result->similarity * 100, 2);
                $kategori = 'KURANG';
                if ($skor >= 80) $kategori = 'SANGAT_RELEVAN';
                elseif ($skor >= 50) $kategori = 'CUKUP';

                EvaluasiRelevansi::updateOrCreate(['id_usulan' => $usulan->id], ['id_konsep_kelurahan' => $konsep->id, 'skor_relevansi' => $skor, 'kategori' => $kategori]);
                $berhasil++;
            } catch (\Throwable $e) {
                $gagal++;
                Log::error("Gagal hitung relevansi usulan ID {$usulan->id}: " . $e->getMessage());
            }
        }
        return ['total' => $usulans->count(), 'berhasil' => $berhasil, 'gagal' => $gagal];
    }

    public function embedUsulan(Usulan $usulan): void
    {
        $permasalahan = strip_tags($usulan->permasalahan ?? '');
        $manfaat = strip_tags($usulan->manfaat ?? '');
        $teksLengkap = substr(trim("Permasalahan: {$permasalahan}. Manfaat: {$manfaat}"), 0, 8000);

        $vec = $this->embedding->embed($teksLengkap);
        $vecStr = '[' . implode(',', $vec) . ']';

        DB::statement('UPDATE usulan SET embedding_vector = ?::vector, embedding_model = ?, embedding_updated_at = ? WHERE id = ?', [$vecStr, $this->embedding->modelName(), now(), $usulan->id]);
    }

    public function embedItem(ItemKamusUsulan $item): void
    {
        $namaItem = strip_tags($item->nama_item ?? '');
        $kategori = strip_tags($item->kategori?->nama_kategori ?? '');
        $definisi = strip_tags($item->definisi_operasional ?? '');
        $syarat = strip_tags($item->syarat_ketentuan ?? '');
        $keywords = strip_tags($item->keywords ?? ''); 

        $teks = substr(trim("{$namaItem} {$kategori} {$definisi} {$syarat} Keywords: {$keywords}"), 0, 8000);
        $vec = $this->embedding->embed($teks);
        $vecStr = '[' . implode(',', $vec) . ']';

        DB::statement('UPDATE item_kamus_usulan SET embedding_vector = ?::vector, embedding_model = ?, embedding_updated_at = ? WHERE id = ?', [$vecStr, $this->embedding->modelName(), now(), $item->id]);
    }

    public function embedSemuaKamus(int $tahunKamus, bool $reembed = false): array
    {
        $modelAktif = $this->embedding->modelName();
        $query = ItemKamusUsulan::where('tahun_kamus', $tahunKamus)->where('aktif', true)->with('kategori');

        if (! $reembed) {
            $query->where(function ($q) use ($modelAktif) {
                $q->whereNull('embedding_vector')->orWhere('embedding_model', '!=', $modelAktif)->orWhereNull('embedding_model');
            });
        }

        $items = $query->get();
        $berhasil = 0; $gagal = 0; $errors = [];

        foreach ($items as $item) {
            $success = false; $attempts = 0; $maxAttempts = 2;
            while (! $success && $attempts < $maxAttempts) {
                try {
                    $this->embedItem($item);
                    $success = true; $berhasil++; usleep(1000000); 
                } catch (\Throwable $e) {
                    $attempts++;
                    if ($attempts >= $maxAttempts) {
                        $gagal++; $errors[$item->id] = $e->getMessage();
                        Log::error("Gagal embed item ID {$item->id} setelah {$maxAttempts} percobaan: " . $e->getMessage());
                    } else { sleep(2); }
                }
            }
        }
        return ['model' => $modelAktif, 'total' => $items->count(), 'berhasil' => $berhasil, 'gagal' => $gagal, 'errors' => $errors];
    }

    public function rerankDenganLLM(string $teksWarga, Collection $kandidatKamus): Collection
    {
        if ($kandidatKamus->isEmpty()) return $kandidatKamus;

        $daftarKandidat = "";
        foreach ($kandidatKamus as $index => $item) {
            $definisiSingkat = substr(strip_tags($item->definisi_operasional ?? ''), 0, 80);
            $daftarKandidat .= "ID: {$item->id} | Nama: {$item->nama_item} | Keyword: {$item->keywords} | Definisi: {$definisiSingkat}...\n";
        }

        $prompt = "Kamu adalah Sistem Pendukung Keputusan dan Ahli Perencanaan Pembangunan Daerah yang sangat teliti.\n";
        $prompt .= "Tugasmu mencocokkan 'Teks Usulan Warga' dengan 'Kandidat Kamus Usulan'.\n\n";
        $prompt .= "Teks Usulan Warga: \"" . strip_tags($teksWarga) . "\"\n\n";
        $prompt .= "Kandidat:\n" . $daftarKandidat . "\n\n";
        $prompt .= "PANDUAN SKOR (0-100):\n- 85-100: Sama persis/bersinonim kuat dengan nama_item atau keywords.\n- 50-79: Masih satu rumpun masalah.\n- 0-49: Tidak relevan.\n";
        $prompt .= "Kembalikan HANYA JSON array: [{\"id\": 12, \"skor\": 92, \"alasan\": \"...\"}]. Urutkan dari skor tertinggi.\n";
        $prompt .= "PENTING: Jika warga menyebut kata di keywords (stunting, got, talud), beri skor 90-100.\n";

        try {
            $textResponse = $this->callAiProvider($prompt, 1000);
            $textResponse = trim(preg_replace('/```json/i', '', $textResponse));
            $textResponse = trim(preg_replace('/```/', '', $textResponse));
            $hasilLLM = json_decode($textResponse, true);
            
            if (!is_array($hasilLLM)) {
                Log::error('Rerank LLM: Gagal decode JSON. Respons: ' . substr($textResponse, 0, 300));
                return $kandidatKamus;
            }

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
            return $kandidatKamus;
        }
    }

    public function analisisKualitasKonsepKampung(\App\Models\KonsepKampung $kampung, string $temaKelurahan): void
    {
        $teksKampung = strip_tags($kampung->konsep_pembangunan ?? '');
        if (strlen(trim($teksKampung)) < 20) {
            $kampung->update(['ai_skor_kualitas' => 0, 'ai_skor_keselarasan' => 0, 'ai_catatan' => 'Teks konsep kosong/terlalu pendek.', 'ai_dianalisis_pada' => now()]);
            return;
        }

        $prompt = "Kamu adalah ahli perencanaan pembangunan daerah yang sangat teliti. Nilai kualitas dokumen usulan kampung berdasarkan data berikut:\n\n";
        $prompt .= "Tema Kelurahan: \"" . strip_tags($temaKelurahan) . "\"\n";
        $prompt .= "Konsep Kampung (Tema): \"{$teksKampung}\"\n";
        $prompt .= "Lokasi Prioritas: \"" . strip_tags($kampung->lokasi_prioritas ?? '-') . "\"\n\n";
        
        $prompt .= "ATURAN PENILAIAN:\n";
        $prompt .= "1. Berikan skor 0-100 untuk 'skor_kualitas' (seberapa detail dan relevan isian kampung dengan tema kelurahan).\n";
        $prompt .= "2. Berikan skor 0-100 untuk 'skor_keselarasan' (seberapa nyambung konsep kampung dengan tema kelurahan).\n";
        $prompt .= "3. PERHATIAN KHUSUS: Cek kolom 'Lokasi Prioritas'. Jika kolom tersebut diisi dengan NAMA KEGIATAN/USULAN (contoh: 'Pelatihan Budaya', 'Pengadaan Tenda', 'Pembuatan MCK') dan BUKAN berupa nama tempat/patokan lokasi (contoh: 'RW 05', 'Jalan Malioboro', 'Kampung X'), maka berikan penalti pada skor_kualitas (maksimal 60) dan tuliskan catatan tegas bahwa operator salah mengisi kolom lokasi.\n";
        $prompt .= "4. Tulis 'catatan' maksimal 2 kalimat yang menjelaskan alasan skor. Jika ada kesalahan pengisian form, sebutkan secara spesifik.\n\n";

        $prompt .= "Kembalikan HANYA JSON: {\"skor_kualitas\": (0-100), \"skor_keselarasan\": (0-100), \"catatan\": \"alasan singkat\"}";

        try {
            $textResponse = $this->callAiProvider($prompt, 500);
            $textResponse = trim(preg_replace('/```json/i', '', $textResponse));
            $textResponse = trim(preg_replace('/```/', '', $textResponse));
            $data = json_decode($textResponse, true);

            if (isset($data['skor_kualitas'])) {
                $kampung->update(['ai_skor_kualitas' => (int) $data['skor_kualitas'], 'ai_skor_keselarasan' => (int) ($data['skor_keselarasan'] ?? 0), 'ai_catatan' => $data['catatan'] ?? '-', 'ai_dianalisis_pada' => now()]);
            }
        } catch (\Throwable $e) {
            Log::error('Gagal analisis konsep kampung ID ' . $kampung->id . ': ' . $e->getMessage());
        }
    }

    public function analisisSasaranUsulan(\App\Models\Usulan $usulan, \Illuminate\Support\Collection $sasaranList): void
    {
        if ($usulan->ai_sasaran_id) return;
        $daftarSasaran = $sasaranList->map(fn($s) => "ID: {$s->id} | Sasaran: {$s->nama} | Keyword: {$s->keywords}")->implode("\n");

        $prompt = "Cocokkan teks usulan warga ke salah satu Sasaran RPJMD berikut:\n";
        $prompt .= "Teks Usulan: \"" . strip_tags($usulan->permasalahan) . "\"\n\n";
        $prompt .= "Daftar Sasaran:\n{$daftarSasaran}\n";
        $prompt .= "Kembalikan HANYA JSON: {\"id_sasaran\": 3, \"skor\": 90}";

        try {
            $response = $this->callAiProvider($prompt, 300);
            $responseClean = trim(preg_replace('/```json/i', '', $response));
            $responseClean = trim(preg_replace('/```/', '', $responseClean));
            
            $idSasaran = null; $skor = 80;
            if (preg_match('/"id_sasaran"\s*:\s*(\d+)/', $responseClean, $matches)) $idSasaran = (int) $matches[1];
            if (preg_match('/"skor"\s*:\s*(\d+)/', $responseClean, $matches)) $skor = (int) $matches[1];

            if ($idSasaran) $usulan->update(['ai_sasaran_id' => $idSasaran, 'ai_skor_sasaran' => $skor, 'ai_dianalisis_pada' => now()]);
        } catch (\Throwable $e) {
            Log::error('Gagal analisis sasaran usulan ID ' . $usulan->id . ': ' . $e->getMessage());
        }
    }

    public function analisisSasaranKonsepKelurahan(\App\Models\KonsepKelurahan $konsep, \Illuminate\Support\Collection $sasaranList): void
    {
        $teksKelurahan = strip_tags($konsep->tema_utama ?? '');
        if (strlen(trim($teksKelurahan)) < 10) { $konsep->update(['ai_skor_sasaran' => 0, 'ai_dianalisis_pada' => now()]); return; }

        $daftarSasaran = $sasaranList->map(fn($s) => "ID: {$s->id} | Sasaran: {$s->nama} | Keyword: {$s->keywords}")->implode("\n");

        $prompt = "Cocokkan Tema Utama Kelurahan ke salah satu Sasaran RPJMD berikut:\n";
        $prompt .= "Tema Kelurahan: \"{$teksKelurahan}\"\n\n";
        $prompt .= "Daftar Sasaran:\n{$daftarSasaran}\n";
        $prompt .= "Kembalikan HANYA JSON: {\"id_sasaran\": 3, \"skor\": 90}";

        try {
            $response = $this->callAiProvider($prompt, 300);
            $responseClean = trim(preg_replace('/```json/i', '', $response));
            $responseClean = trim(preg_replace('/```/', '', $responseClean));
            
            $idSasaran = null; $skor = 80;
            if (preg_match('/"id_sasaran"\s*:\s*(\d+)/', $responseClean, $matches)) $idSasaran = (int) $matches[1];
            if (preg_match('/"skor"\s*:\s*(\d+)/', $responseClean, $matches)) $skor = (int) $matches[1];

            if ($idSasaran) $konsep->update(['ai_sasaran_id' => $idSasaran, 'ai_skor_sasaran' => $skor, 'ai_dianalisis_pada' => now()]);
        } catch (\Throwable $e) {
            Log::error('Gagal analisis sasaran kelurahan ID ' . $konsep->id . ': ' . $e->getMessage());
        }
    }

    public function modelName(): string
    {
        return $this->embedding->modelName();
    }

    public function generateInsight(string $prompt): string
    {
        try {
            return $this->callAiProvider($prompt, 800);
        } catch (\Throwable $e) {
            Log::warning('generateInsight exception: ' . $e->getMessage());
            return '';
        }
    }

    public function analisisSektoral(string $prompt): string
    {
        try {
            // Menggunakan 4000 token untuk analisis panjang
            return $this->callAiProvider($prompt, 4000);
        } catch (\Throwable $e) {
            Log::warning('analisisSektoral exception: ' . $e->getMessage());
            return '';
        }
    }

    public function generateDeepAnalysis(string $prompt): string
    {
        try {
            // Gunakan 3000 token khusus untuk Analisis Mendalam
            return $this->callAiProvider($prompt, 3000);
        } catch (\Throwable $e) {
            Log::warning('generateDeepAnalysis exception: ' . $e->getMessage());
            return '';
        }
    }

    // =========================================================================
    // FASE 20: AUTO-MAP SEKTORAL — Embedding + AI Rerank
    // =========================================================================

    /**
     * Embed satu SektoralDataset (nama + metadata).
     * Update embedding_vector, embedding_model, embedding_updated_at.
     */
    public function embedSektoralDataset(\App\Models\SektoralDataset $dataset): void
    {
        $parts = [];
        $parts[] = "Dataset: " . strip_tags($dataset->nama ?? '');
        if (!empty($dataset->bidang_urusan_nama)) {
            $parts[] = "Bidang Urusan: " . strip_tags($dataset->bidang_urusan_nama);
        }
        if (!empty($dataset->satuan)) {
            $parts[] = "Satuan: " . strip_tags($dataset->satuan);
        }
        if (!empty($dataset->definisi)) {
            $parts[] = "Definisi: " . substr(strip_tags($dataset->definisi), 0, 500);
        }
        if (!empty($dataset->konsep)) {
            $parts[] = "Konsep: " . substr(strip_tags($dataset->konsep), 0, 500);
        }

        $teks = substr(trim(implode('. ', $parts)), 0, 8000);
        $vec = $this->embedding->embed($teks);
        $vecStr = '[' . implode(',', $vec) . ']';

        DB::statement(
            'UPDATE sektoral_dataset
             SET embedding_vector = ?::vector,
                 embedding_model = ?,
                 embedding_updated_at = ?
             WHERE id = ?',
            [$vecStr, $this->embedding->modelName(), now(), $dataset->id]
        );

        // Refresh model agar embedding_vector & embedding_model
        // bisa langsung dibaca oleh prefilterKategoriForDataset (di loop berikutnya)
        $dataset->refresh();
    }

    /**
     * Embed satu KategoriItem (nama + kode + top 5 item di dalamnya).
     */
    public function embedKategoriItem(\App\Models\KategoriItem $kategori): void
    {
        $parts = [];
        $parts[] = "Kategori Usulan: " . strip_tags($kategori->nama_kategori ?? '');
        if (!empty($kategori->kode_kategori)) {
            $parts[] = "Kode: " . $kategori->kode_kategori;
        }

        $items = \App\Models\ItemKamusUsulan::where('tenant_id', $kategori->tenant_id)
            ->where('id_kategori_item', $kategori->id)
            ->where('aktif', true)
            ->orderBy('urutan_dalam_kategori')
            ->take(5)
            ->pluck('nama_item')
            ->filter()
            ->toArray();

        if (!empty($items)) {
            $parts[] = "Contoh item usulan: " . implode(', ', array_map('strip_tags', $items));
        }

        $teks = substr(trim(implode('. ', $parts)), 0, 8000);
        $vec = $this->embedding->embed($teks);
        $vecStr = '[' . implode(',', $vec) . ']';

        DB::statement(
            'UPDATE kategori_item
             SET embedding_vector = ?::vector,
                 embedding_model = ?,
                 embedding_updated_at = ?
             WHERE id = ?',
            [$vecStr, $this->embedding->modelName(), now(), $kategori->id]
        );
    }

    /**
     * Pre-filter: Top-N kategori paling mirip dengan dataset (via pgvector).
     */
    public function prefilterKategoriForDataset(\App\Models\SektoralDataset $dataset, int $tahunKamus, int $n = 5): array
    {
        $vec = $dataset->getEmbeddingArray();
        if (empty($vec)) return [];

        $vecStr = '[' . implode(',', $vec) . ']';

        try {
            $rows = DB::select(
                "SELECT id, nama_kategori, kode_kategori,
                        1 - (embedding_vector <=> ?::vector) AS similarity
                 FROM kategori_item
                 WHERE tenant_id = ?
                   AND tahun_kamus = ?
                   AND aktif = TRUE
                   AND embedding_vector IS NOT NULL
                 ORDER BY embedding_vector <=> ?::vector
                 LIMIT ?",
                [$vecStr, $dataset->tenant_id, $tahunKamus, $vecStr, $n]
            );
            return array_map(fn($r) => [
                'id' => (int) $r->id,
                'nama_kategori' => $r->nama_kategori,
                'kode_kategori' => $r->kode_kategori,
                'similarity' => (float) $r->similarity,
            ], $rows);
        } catch (\Throwable $e) {
            Log::error('prefilterKategoriForDataset error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * AI Rerank: nilai relevansi 1 dataset terhadap kandidat kategori.
     * Return: array of {id_kategori, skor, alasan} — urut dari skor tertinggi.
     */
    public function rerankKategoriForDataset(\App\Models\SektoralDataset $dataset, array $kandidat): array
    {
        if (empty($kandidat)) return [];

        $profil = "- Nama Dataset: {$dataset->nama}\n";
        if (!empty($dataset->bidang_urusan_nama)) $profil .= "- Bidang Urusan: {$dataset->bidang_urusan_nama}\n";
        if (!empty($dataset->satuan)) $profil .= "- Satuan: {$dataset->satuan}\n";
        if (!empty($dataset->definisi)) $profil .= "- Definisi: " . substr(strip_tags($dataset->definisi), 0, 300) . "\n";
        if (!empty($dataset->konsep)) $profil .= "- Konsep: " . substr(strip_tags($dataset->konsep), 0, 300) . "\n";

        $daftar = "";
        foreach ($kandidat as $k) {
            $daftar .= "ID: {$k['id']} | Nama: {$k['nama_kategori']} | Kode: {$k['kode_kategori']}\n";
        }

        $prompt = "Kamu adalah analis data perencanaan pembangunan daerah.\n";
        $prompt .= "Tugas: menilai relevansi antara satu Dataset Sektoral (indikator makro) dengan daftar Kategori Usulan Warga.\n\n";
        $prompt .= "=== DATASET ===\n{$profil}\n";
        $prompt .= "=== KANDIDAT KATEGORI ===\n{$daftar}\n";
        $prompt .= "PANDUAN SKOR RELEVANSI (0-100):\n";
        $prompt .= "- 80-100: Sangat relevan. Dataset bisa langsung menginformasikan/mengkorelasikan usulan warga pada kategori ini. Contoh: Dataset 'Kemiskinan' ↔ Kategori 'Kesejahteraan Sosial'.\n";
        $prompt .= "- 60-79: Cukup relevan. Ada keterkaitan signifikan.\n";
        $prompt .= "- 40-59: Lemah. Keterkaitan tidak langsung.\n";
        $prompt .= "- 0-39: Tidak relevan.\n\n";
        $prompt .= "ATURAN:\n";
        $prompt .= "- Nilai berdasarkan SEMANTIK DOMAIN, bukan sekadar kemiripan kata.\n";
        $prompt .= "- Bisa memberi skor rendah jika dataset memang tidak relevan dengan kategori.\n";
        $prompt .= "- JANGAN memaksakan semua kategori relevan.\n\n";
        $prompt .= "Kembalikan HANYA JSON array tanpa markdown:\n";
        $prompt .= "[{\"id\": 12, \"skor\": 85, \"alasan\": \"Alasan singkat maks 15 kata\"}, ...]\n";
        $prompt .= "Urutkan dari skor tertinggi.\n";

        try {
            $raw = $this->callAiProvider($prompt, 1500);
            $raw = trim(preg_replace('/```json/i', '', $raw));
            $raw = trim(preg_replace('/```/', '', $raw));
            $arr = json_decode($raw, true);

            if (!is_array($arr)) {
                Log::warning('rerankKategoriForDataset: JSON invalid. Respons: ' . substr($raw, 0, 200));
                return [];
            }

            $kandidatIds = array_column($kandidat, 'id');
            $hasil = [];
            foreach ($arr as $item) {
                $id = (int) ($item['id'] ?? 0);
                if (!in_array($id, $kandidatIds)) continue;
                $hasil[] = [
                    'id_kategori' => $id,
                    'skor' => max(0, min(100, (int) ($item['skor'] ?? 0))),
                    'alasan' => (string) ($item['alasan'] ?? ''),
                ];
            }
            usort($hasil, fn($a, $b) => $b['skor'] <=> $a['skor']);
            return $hasil;
        } catch (\Throwable $e) {
            Log::warning('rerankKategoriForDataset exception: ' . $e->getMessage());
            return [];
        }
    }
}