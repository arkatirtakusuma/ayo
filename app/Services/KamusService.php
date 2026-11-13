<?php

namespace App\Services;

use App\Enums\StatusKamusTahun;
use App\Models\ItemKamusUsulan;
use App\Models\ItemKriteriaKewenangan;
use App\Models\KamusTahun;
use App\Models\KategoriItem;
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

    /**
     * Clone seluruh data kamus (kategori, item, kriteria kewenangan, embedding)
     * dari $sourceYear ke $targetYear.
     *
     * Guard: Menolak clone jika $targetYear berada di luar periode RPJMD yang sama
     * dengan $sourceYear (berdasarkan kategori_item.periode_mulai/periode_akhir).
     */
    public function clone(int $sourceYear, int $targetYear, User $user): array
    {
        // ========== VALIDASI DASAR ==========
        if ($sourceYear === $targetYear) {
            throw new \InvalidArgumentException('Tahun sumber dan target tidak boleh sama.');
        }

        // ========== GUARD 1: TOLAK CLONE LINTAS PERIODE RPJMD ==========
        $sourcePeriode = KategoriItem::where('tenant_id', $user->tenant_id)
            ->where('tahun_kamus', $sourceYear)
            ->whereNotNull('periode_mulai')
            ->whereNotNull('periode_akhir')
            ->first();

        if ($sourcePeriode) {
            $targetInSamePeriode = (
                $targetYear >= $sourcePeriode->periode_mulai
                && $targetYear <= $sourcePeriode->periode_akhir
            );

            if (! $targetInSamePeriode) {
                throw new \RuntimeException(
                    "Clone ditolak. Tahun sumber {$sourceYear} berada dalam periode RPJMD "
                    . "{$sourcePeriode->periode_mulai}-{$sourcePeriode->periode_akhir}. "
                    . "Tahun target {$targetYear} berada di luar periode tersebut. "
                    . "Silakan buat RPJMD periode baru terlebih dahulu sebelum clone kamus lintas periode."
                );
            }
        }

        // ========== VALIDASI DATA SUMBER ==========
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
            $tenantId = $user->tenant_id;

            // ========== STEP 1: CLONE KATEGORI ITEM ==========
            $kategoris = KategoriItem::where('tenant_id', $tenantId)
                ->where('tahun_kamus', $sourceYear)
                ->where('aktif', true)
                ->get();

            $kategoriMap = []; // old_id => new_id
            $kategoriBaru = 0;

            foreach ($kategoris as $kat) {
                // Cek apakah kategori dengan kode sama sudah ada di target
                $existingKat = KategoriItem::where('tenant_id', $tenantId)
                    ->where('tahun_kamus', $targetYear)
                    ->where('kode_kategori', $kat->kode_kategori)
                    ->first();

                if ($existingKat) {
                    $kategoriMap[$kat->id] = $existingKat->id;
                } else {
                    $newKat = $kat->replicate(['created_at', 'updated_at']);
                    $newKat->tahun_kamus = $targetYear;
                    // periode_mulai & periode_akhir ikut ter-replicate otomatis
                    // (guard di atas menjamin periode masih sama)
                    $newKat->save();
                    $kategoriMap[$kat->id] = $newKat->id;
                    $kategoriBaru++;
                }
            }

            // ========== STEP 2: CLONE ITEM KAMUS ==========
            $mapId = []; // old_item_id => new_item_id
            $cloned = 0;

            foreach ($items as $source) {
                $new = $source->replicate(['created_at', 'updated_at']);
                $new->tahun_kamus       = $targetYear;
                $new->id_kategori_item  = $kategoriMap[$source->id_kategori_item] ?? $source->id_kategori_item;
                $new->status_perubahan  = 'TETAP';
                $new->id_item_induk     = null; // Akan di-link di Step 3
                $new->kode_konsep       = $source->kode_konsep;
                $new->save();

                $mapId[$source->id] = $new->id;
                $cloned++;
            }

            // ========== STEP 3: LINK ID_ITEM_INDUK (parent-child) ==========
            foreach ($items as $source) {
                if (isset($mapId[$source->id])) {
                    ItemKamusUsulan::where('id', $mapId[$source->id])
                        ->update(['id_item_induk' => $source->id]);
                }
            }

            // ========== STEP 4: CLONE KRITERIA KEWENANGAN ==========
            $kriteriaCount = 0;
            foreach ($items as $source) {
                if (! isset($mapId[$source->id])) {
                    continue;
                }

                $kriterias = ItemKriteriaKewenangan::where('id_item', $source->id)->get();
                foreach ($kriterias as $krit) {
                    $newKrit = $krit->replicate(['created_at', 'updated_at']);
                    $newKrit->id_item = $mapId[$source->id];
                    $newKrit->save();
                    $kriteriaCount++;
                }
            }

            // ========== STEP 5: COPY EMBEDDING VECTOR ==========
            $copiedEmbedding = 0;
            if (Schema::hasColumn('item_kamus_usulan', 'embedding_vector')) {
                $copiedEmbedding = DB::update("
                    UPDATE item_kamus_usulan t
                    SET embedding_vector     = s.embedding_vector,
                        embedding_updated_at = s.embedding_updated_at,
                        embedding_model      = s.embedding_model
                    FROM item_kamus_usulan s
                    WHERE t.tahun_kamus   = ?
                      AND t.id_item_induk = s.id
                      AND s.embedding_vector IS NOT NULL
                ", [$targetYear]);
            }

            // ========== STEP 6: PASTIKAN KAMUS_TAHUN ADA (DRAFT) ==========
            KamusTahun::updateOrCreate(
                ['tahun_kamus' => $targetYear],
                ['status' => StatusKamusTahun::DRAFT->value],
            );

            DB::commit();

            return [
                'cloned'   => $cloned,
                'kategori' => $kategoriBaru,
                'kriteria' => $kriteriaCount,
                'embedded' => $copiedEmbedding,
                'source'   => $sourceYear,
                'target'   => $targetYear,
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

        if ($kamus->status === StatusKamusTahun::CLOSED) {
            throw new \RuntimeException("Kamus tahun {$tahun} sudah ditutup. Tidak bisa dibuka lagi kecuali di-revert ke Draft.");
        }

        // TAMBAHKAN GUARD INI: Cek apakah ada tahun lain yang sedang OPEN
        $tahunLainOpen = KamusTahun::where('status', StatusKamusTahun::OPEN->value)
            ->where('tahun_kamus', '!=', $tahun)
            ->first();

        if ($tahunLainOpen) {
            throw new \RuntimeException(
                "Gagal membuka kamus {$tahun}. Kamus tahun {$tahunLainOpen->tahun_kamus} masih berstatus OPEN. " .
                "Silakan tutup terlebih dahulu kamus tahun {$tahunLainOpen->tahun_kamus} sebelum membuka tahun {$tahun}."
            );
        }

        $jumlah = ItemKamusUsulan::where('tahun_kamus', $tahun)->where('aktif', true)->count();
        if ($jumlah === 0) {
            throw new \RuntimeException("Tidak bisa buka kamus {$tahun} karena belum ada item aktif.");
        }

        DB::beginTransaction();
        try {
            $fromStatus = $kamus->status->value;

            $kamus->forceFill([
                'status'       => StatusKamusTahun::OPEN->value,
                'dibuka_oleh'  => $user->id,
                'dibuka_pada'  => now(),
                'ditutup_oleh' => null,
                'ditutup_pada' => null,
            ])->save();

            $this->logTransition($kamus, $fromStatus, 'OPEN', 'BUKA', $user);

            DB::commit();
            return $kamus;
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function close(int $tahun, User $user, ?string $alasanTutupAwal = null): KamusTahun
    {
        $kamus = KamusTahun::where('tahun_kamus', $tahun)->firstOrFail();

        if ($kamus->status === StatusKamusTahun::CLOSED) {
            throw new \RuntimeException("Kamus tahun {$tahun} sudah berstatus CLOSED.");
        }

        // ✅ Cek apakah window siklus masih berjalan
        $konfigurasi = \App\Models\KonfigurasiSiklus::where('tahun_siklus', $tahun)->first();
        $windowMasihAktif = false;
        $windowAkhirFormatted = null;

        if ($konfigurasi && $konfigurasi->window_akhir) {
            $windowMasihAktif = now()->lte($konfigurasi->window_akhir);
            $windowAkhirFormatted = $konfigurasi->window_akhir->translatedFormat('d F Y');
        }

        // ✅ Jika window masih aktif, WAJIB alasan penutupan dini
        if ($windowMasihAktif) {
            if (empty(trim((string) $alasanTutupAwal))) {
                throw new \RuntimeException(
                    "Window input siklus untuk tahun {$tahun} masih berjalan hingga {$windowAkhirFormatted}. " .
                    "Jika Anda yakin ingin menutup kamus lebih awal, harap isi alasan penutupan awal (minimal 10 karakter)."
                );
            }

            if (strlen(trim((string) $alasanTutupAwal)) < 10) {
                throw new \RuntimeException("Alasan penutupan awal minimal 10 karakter.");
            }
        }

        DB::beginTransaction();
        try {
            $fromStatus = $kamus->status->value;

            $kamus->forceFill([
                'status'       => StatusKamusTahun::CLOSED->value,
                'ditutup_oleh' => $user->id,
                'ditutup_pada' => now(),
            ])->save();

            // Log dengan alasan jika tutup awal
            $alasanLog = $alasanTutupAwal
                ? "[DITUTUP LEBIH AWAL dari window {$windowAkhirFormatted}] " . trim($alasanTutupAwal)
                : null;

            $this->logTransition($kamus, $fromStatus, 'CLOSED', 'TUTUP', $user, $alasanLog);

            DB::commit();
            return $kamus;
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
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

    public const MATERIAL_FIELDS = [
        'nama_item',
        'keywords',
        'definisi_operasional',
        'syarat_ketentuan',
        'harga_satuan_min',
        'harga_satuan_max',
        'satuan',
    ];
    
    /**
     * Deteksi perbedaan field material antara item baru vs parent (tahun lalu).
     * Return array [field => ['old' => ..., 'new' => ...]].
     * Kosong kalau tidak ada parent atau tidak ada diff material.
     */
    public function detectMaterialDiff(ItemKamusUsulan $new, ?ItemKamusUsulan $old): array
    {
        if (! $old) {
            return [];
        }
    
        $diffs = [];
        foreach (self::MATERIAL_FIELDS as $field) {
            $oldVal = $this->normalizeForDiff($field, $old->{$field} ?? null);
            $newVal = $this->normalizeForDiff($field, $new->{$field} ?? null);
    
            if ($oldVal !== $newVal) {
                $diffs[$field] = [
                    'old' => $old->{$field} ?? null,
                    'new' => $new->{$field} ?? null,
                ];
            }
        }
    
        return $diffs;
    }
    
    /**
     * Cari item tahun sebelumnya sebagai pembanding.
     * Prioritas: id_item_induk → kode_konsep tahun sebelumnya.
     */
    public function findParentItem(ItemKamusUsulan $item): ?ItemKamusUsulan
    {
        if ($item->id_item_induk) {
            return ItemKamusUsulan::withoutGlobalScopes()->find($item->id_item_induk);
        }
    
        if ($item->kode_konsep) {
            return ItemKamusUsulan::withoutGlobalScopes()
                ->where('tenant_id', $item->tenant_id)
                ->where('kode_konsep', $item->kode_konsep)
                ->where('tahun_kamus', '<', $item->tahun_kamus)
                ->orderByDesc('tahun_kamus')
                ->first();
        }
    
        return null;
    }
    
    /**
     * Normalisasi nilai sebelum dibandingkan.
     * Tujuan: cegah false positive dari formatting/kosmetik.
     */
    private function normalizeForDiff(string $field, $value)
    {
        if ($value === null || $value === '') {
            return null;
        }
    
        if (in_array($field, ['definisi_operasional', 'syarat_ketentuan'], true)) {
            $text = strip_tags((string) $value);
            $text = preg_replace('/\s+/u', ' ', $text);
            return trim($text);
        }
    
        if (in_array($field, ['harga_satuan_min', 'harga_satuan_max'], true)) {
            return is_numeric($value) ? (float) $value : null;
        }

        // ========== TAMBAHAN UNTUK KEYWORDS ==========
        // Standarisasi: huruf kecil, hapus spasi di sekitar koma
        if ($field === 'keywords') {
            $text = trim((string) $value);
            return strtolower(preg_replace('/\s*,\s*/', ',', $text)); 
        }
        // ==============================================
    
        return trim((string) $value);
    }

    /**
     * Revert CLOSED → DRAFT.
     *
     * Aturan:
     * - Hanya status CLOSED yang bisa di-revert.
     * - Jika ada usulan di tahun tsb → hanya Super Admin (role ADMIN) yang bisa, dengan alasan wajib.
     * - Jika tidak ada usulan → Bappeda bisa langsung (alasan opsional).
     *
     * @throws \RuntimeException
     */
    public function revertToDraft(int $tahun, User $user, ?string $alasan = null): KamusTahun
    {
        $kamus = KamusTahun::where('tahun_kamus', $tahun)->firstOrFail();

        if ($kamus->status->value !== 'CLOSED') {
            throw new \RuntimeException("Hanya kamus berstatus CLOSED yang bisa di-revert. Status saat ini: {$kamus->status->label()}.");
        }

        $adaUsulan = \App\Models\Usulan::withoutGlobalScopes()
            ->where('tahun_siklus', $tahun)
            ->exists();

        $isSuperAdmin = $user->role === \App\Enums\Role::ADMIN;

        if ($adaUsulan && ! $isSuperAdmin) {
            throw new \RuntimeException(
                "Tidak bisa revert: ada usulan yang tercatat di tahun {$tahun}. " .
                "Revert memerlukan otorisasi Super Admin (SaaS Provider) dengan alasan wajib."
            );
        }

        if ($adaUsulan && $isSuperAdmin && empty(trim((string) $alasan))) {
            throw new \RuntimeException(
                "Super Admin wajib menyertakan alasan revert saat ada usulan di tahun {$tahun}. " .
                "Alasan akan tercatat di audit log."
            );
        }

        DB::beginTransaction();
        try {
            $fromStatus = $kamus->status->value;

            $kamus->forceFill([
                'status'       => StatusKamusTahun::DRAFT->value,
                'dibuka_oleh'  => null,
                'dibuka_pada'  => null,
                'ditutup_oleh' => null,
                'ditutup_pada' => null,
            ])->save();

            $this->logTransition($kamus, $fromStatus, 'DRAFT', 'REVERT_DRAFT', $user, $alasan);

            \Log::warning('Kamus tahun di-revert ke DRAFT', [
                'tahun' => $tahun,
                'user_id' => $user->id,
                'role' => $user->role->value ?? 'unknown',
                'ada_usulan' => $adaUsulan,
                'alasan' => $alasan,
            ]);

            DB::commit();
            return $kamus;
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Catat transisi status kamus ke log audit.
     */
    private function logTransition(
        KamusTahun $kamus,
        ?string $fromStatus,
        string $toStatus,
        string $action,
        User $user,
        ?string $alasan = null,
    ): void {
        \App\Models\KamusTahunLog::create([
            'tenant_id'      => $kamus->tenant_id,
            'kamus_tahun_id' => $kamus->id,
            'tahun_kamus'    => $kamus->tahun_kamus,
            'action'         => $action,
            'from_status'    => $fromStatus,
            'to_status'      => $toStatus,
            'alasan'         => $alasan,
            'acted_by'       => $user->id,
        ]);
    }
}