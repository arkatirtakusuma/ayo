<?php

namespace App\Services;

use App\Enums\EntitasAudit;
use App\Enums\JenisAksi;
use App\Models\Usulan;
use App\Models\UsulanTerkait;
use App\Models\User;
use App\Services\Embedding\EmbeddingProvider;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DuplikasiService
{
    public function __construct(
        private EmbeddingProvider $embedding,
        private GeotagService $geotag,
        private AuditService $audit,
    ) {}

    /**
     * Cari kandidat duplikat untuk usulan.
     * Filter spasial dulu (radius), baru hitung similarity teks.
     */
    public function cariKandidat(
        Usulan $usulan,
        int $radiusMeter = 200,
        float $thresholdGabungan = 0.70,
    ): Collection {
        $lokasi = $this->geotag->getLokasiPekerjaan($usulan);

        // Jika tidak ada koordinat, fallback: cari di wilayah yang sama
        if (! $lokasi || ! $lokasi['lat'] || ! $lokasi['lng']) {
            return $this->cariKandidatTanpaKoordinat($usulan, $thresholdGabungan);
        }

        // 1. Filter spasial
        $kandidatSpasial = $this->geotag->cariUsulanDalamRadius(
            $lokasi['lat'],
            $lokasi['lng'],
            $radiusMeter,
            $usulan->id,
            50,
        );

        if ($kandidatSpasial->isEmpty()) {
            return collect();
        }

        // 2. Ambil teks lengkap untuk kandidat
        $ids = $kandidatSpasial->pluck('id')->toArray();
        $usulanKandidat = Usulan::whereIn('id', $ids)->get()->keyBy('id');

        // 3. Batch embed: index 0 = target, sisanya = kandidat
        $teksTarget = $this->teksUntukEmbedding($usulan);
        $teksKandidat = $usulanKandidat->map(fn ($u) => $this->teksUntukEmbedding($u))->values()->all();
        $semuaTeks = array_merge([$teksTarget], $teksKandidat);

        $embeddings = $this->embedding->embedBatch($semuaTeks);
        $vecTarget = $embeddings[0];

        // 4. Hitung similarity per kandidat
        $hasil = [];
        $idx = 1;
        foreach ($usulanKandidat as $id => $u) {
            $vecKandidat = $embeddings[$idx++];
            $skorTeks = $this->cosineSimilarity($vecTarget, $vecKandidat);

            $jarak = $kandidatSpasial->firstWhere('id', $id)?->jarak_meter ?? $radiusMeter;
            $skorSpasial = max(0, 1 - ($jarak / $radiusMeter));

            $skorGabungan = (0.7 * $skorTeks) + (0.3 * $skorSpasial);

            if ($skorGabungan >= $thresholdGabungan) {
                $hasil[] = (object) [
                    'usulan' => $u,
                    'skor_teks' => round($skorTeks, 4),
                    'skor_spasial' => round($skorSpasial, 4),
                    'skor_gabungan' => round($skorGabungan, 4),
                    'jarak_meter' => round($jarak, 2),
                ];
            }
        }

        usort($hasil, fn ($a, $b) => $b->skor_gabungan <=> $a->skor_gabungan);

        return collect($hasil);
    }

    private function cariKandidatTanpaKoordinat(Usulan $usulan, float $threshold): Collection
    {
        if (! $usulan->id_wilayah) {
            return collect();
        }

        $kandidat = Usulan::where('id', '!=', $usulan->id)
            ->where('id_wilayah', $usulan->id_wilayah)
            ->whereIn('status', ['USULAN_BARU', 'DIVERIFIKASI', 'KEWENANGAN_KELURAHAN', 'DITERUSKAN_KE_KECAMATAN', 'KEWENANGAN_KECAMATAN'])
            ->limit(20)
            ->get();

        if ($kandidat->isEmpty()) {
            return collect();
        }

        $teksTarget = $this->teksUntukEmbedding($usulan);
        $teksKandidat = $kandidat->map(fn ($u) => $this->teksUntukEmbedding($u))->values()->all();
        $semuaTeks = array_merge([$teksTarget], $teksKandidat);
        $embeddings = $this->embedding->embedBatch($semuaTeks);
        $vecTarget = $embeddings[0];

        $hasil = [];
        $idx = 1;
        foreach ($kandidat as $u) {
            $vecKandidat = $embeddings[$idx++];
            $skorTeks = $this->cosineSimilarity($vecTarget, $vecKandidat);

            if ($skorTeks >= $threshold) {
                $hasil[] = (object) [
                    'usulan' => $u,
                    'skor_teks' => round($skorTeks, 4),
                    'skor_spasial' => null,
                    'skor_gabungan' => round($skorTeks, 4),
                    'jarak_meter' => null,
                ];
            }
        }

        usort($hasil, fn ($a, $b) => $b->skor_gabungan <=> $a->skor_gabungan);

        return collect($hasil);
    }

    /**
     * Tandai dua usulan sebagai terkait.
     */
    public function tandaiTerkait(
        Usulan $a,
        Usulan $b,
        string $jenis,
        User $operator,
        ?string $catatan = null,
    ): UsulanTerkait {
        if (! in_array($jenis, ['DUPLIKAT', 'TERKAIT', 'LANJUTAN'])) {
            throw new \InvalidArgumentException("Jenis harus DUPLIKAT, TERKAIT, atau LANJUTAN.");
        }

        if ($a->id === $b->id) {
            throw new \InvalidArgumentException('Tidak bisa menandai usulan dengan dirinya sendiri.');
        }

        // Pastikan urutan: A = lebih lama (id lebih kecil)
        [$idA, $idB] = $a->id < $b->id ? [$a->id, $b->id] : [$b->id, $a->id];

        // Cek sudah ada relasi?
        $existing = UsulanTerkait::where('id_usulan_a', $idA)
            ->where('id_usulan_b', $idB)
            ->first();

        if ($existing) {
            $jenisExisting = is_object($existing->jenis) && property_exists($existing->jenis, 'value')
            ? $existing->jenis->value
            : $existing->jenis;

        throw new \RuntimeException("Relasi sudah ada (jenis: {$jenisExisting}).");
        }

        // Hitung skor jika belum ada
        $skorTeks = null;
        $skorSpasial = null;
        $skorGabungan = null;
        $jarak = null;

        try {
            $lokasiA = $this->geotag->getLokasiPekerjaan($a);
            $lokasiB = $this->geotag->getLokasiPekerjaan($b);

            if ($lokasiA && $lokasiB && $lokasiA['lat'] && $lokasiB['lat']) {
                $jarak = $this->geotag->hitungJarak(
                    $lokasiA['lat'], $lokasiA['lng'],
                    $lokasiB['lat'], $lokasiB['lng'],
                );
            }

            $embeddings = $this->embedding->embedBatch([
                $this->teksUntukEmbedding($a),
                $this->teksUntukEmbedding($b),
            ]);
            $skorTeks = round($this->cosineSimilarity($embeddings[0], $embeddings[1]), 4);
        } catch (\Throwable) {
            // Skor opsional — jangan gagalkan penandaan jika embedding error
        }

        return UsulanTerkait::create([
            'id_usulan_a' => $idA,
            'id_usulan_b' => $idB,
            'jenis' => $jenis,
            'skor_teks' => $skorTeks,
            'skor_spasial' => $skorSpasial,
            'skor_gabungan' => $skorGabungan,
            'jarak_meter' => $jarak,
            'ditandai_oleh' => $operator->id,
            'ditandai_pada' => now(),
            'catatan' => $catatan,
        ]);
    }

    /**
     * Ambil semua usulan yang terkait dengan usulan ini.
     */
    public function getTerkait(Usulan $usulan): Collection
    {
        $sebagaiA = $usulan->terkaitSebagaiA()->with('usulanB')->get()
            ->map(fn ($t) => ['relasi' => $t, 'usulan_lain' => $t->usulanB]);
        $sebagaiB = $usulan->terkaitSebagaiB()->with('usulanA')->get()
            ->map(fn ($t) => ['relasi' => $t, 'usulan_lain' => $t->usulanA]);

        return $sebagaiA->concat($sebagaiB);
    }

    /**
     * Hapus relasi terkait (jika salah tandai).
     */
    public function hapusTerkait(UsulanTerkait $relasi, User $operator): void
    {
        $this->audit->log(
            JenisAksi::DELETE,
            EntitasAudit::USULAN,
            $relasi->id_usulan_a,
            $relasi->toArray(),
            null,
            "Hapus relasi " . (is_object($relasi->jenis) && property_exists($relasi->jenis, 'value')
            ? $relasi->jenis->value
            : $relasi->jenis),
        );

        $relasi->delete();
    }

    private function teksUntukEmbedding(Usulan $usulan): string
    {
        return trim(
            $usulan->permasalahan . ' '
            . ($usulan->manfaat ?? '') . ' '
            . ($usulan->lokasi_pekerjaan_teks ?? '')
        );
    }

    private function cosineSimilarity(array $a, array $b): float
    {
        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        $len = min(count($a), count($b));
        for ($i = 0; $i < $len; $i++) {
            $dot += $a[$i] * $b[$i];
            $normA += $a[$i] * $a[$i];
            $normB += $b[$i] * $b[$i];
        }

        if ($normA == 0 || $normB == 0) {
            return 0.0;
        }

        return $dot / (sqrt($normA) * sqrt($normB));
    }
}