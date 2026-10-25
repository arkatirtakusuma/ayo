<?php

namespace App\Services;

use App\Enums\EntitasAudit;
use App\Enums\Kewenangan;
use App\Enums\StatusUsulan;
use App\Models\ItemKamusUsulan;
use App\Models\ItemKriteriaKewenangan;
use App\Models\Skpd;
use App\Models\Usulan;
use App\Models\UsulanKeputusanKewenangan;
use App\Models\User;
use Illuminate\Support\Collection;

class KewenanganService
{
    public function __construct(
        private AuditService $audit,
        private PenerusanService $penerusan,
    ) {}

    // ============================================================
    // ANALISIS — APA YANG DITAMPILKAN KE OPERATOR
    // ============================================================

    /**
     * Analisis kewenangan untuk sebuah item kamus.
     * Mengembalikan semua kriteria + rekomendasi default.
     */
    public function analisis(ItemKamusUsulan $item): array
    {
        $kriteria = $item->kriteria()
            ->where('aktif', true)
            ->orderBy('prioritas')
            ->get();

        // Rekomendasi default = kriteria dengan is_default=true
        // atau, jika tidak ada, kriteria prioritas tertinggi (angka terkecil)
        $rekomendasi = $kriteria->firstWhere('is_default', true)
            ?? $kriteria->first();

        return [
            'item' => [
                'id' => $item->id,
                'nama' => $item->nama_item,
                'kategori' => $item->kategori?->nama_kategori,
                'kode_ayo' => $item->kode_ayo,
            ],
            'kriteria' => $kriteria->map(fn ($k) => [
                'id' => $k->id,
                'prioritas' => $k->prioritas,
                'nama' => $k->nama_kriteria,
                'tipe_evaluasi' => $k->tipe_evaluasi,
                'kewenangan' => $k->kewenangan_hasil,
                'skpd_pelaksana' => $k->skpdPelaksana ? [
                    'id' => $k->skpdPelaksana->id,
                    'nama' => $k->skpdPelaksana->nama,
                ] : null,
                'is_default' => $k->is_default,
                'catatan' => $k->catatan,
            ])->toArray(),
            'rekomendasi' => $rekomendasi ? [
                'id_kriteria' => $rekomendasi->id,
                'kewenangan' => $rekomendasi->kewenangan_hasil,
                'skpd_pelaksana' => $rekomendasi->skpdPelaksana?->id,
                'alasan' => $rekomendasi->nama_kriteria,
            ] : null,
            'ada_kriteria' => $kriteria->isNotEmpty(),
        ];
    }

    /**
     * Analisis kewenangan langsung dari usulan.
     */
    public function analisisUsulan(Usulan $usulan): array
    {
        if (! $usulan->itemKamus) {
            return [
                'item' => null,
                'kriteria' => [],
                'rekomendasi' => null,
                'ada_kriteria' => false,
                'catatan' => 'Usulan belum memiliki item kamus. Lakukan pencocokan manual terlebih dahulu.',
            ];
        }

        return $this->analisis($usulan->itemKamus);
    }

    // ============================================================
    // KEPUTUSAN — SIMPAN PILIHAN OPERATOR
    // ============================================================

    /**
     * Operator memilih kriteria yang cocok.
     * Sistem otomatis set kewenangan sesuai kriteria.
     */
    public function putuskanBerdasarkanKriteria(
        Usulan $usulan,
        ItemKriteriaKewenangan $kriteria,
        User $operator,
        ?string $catatan = null,
    ): UsulanKeputusanKewenangan {
        $this->validasiKriteriaMilikUsulan($usulan, $kriteria);

        // Validasi: jika kriteria hasil SKPD, harus ada id_skpd_pelaksana
        if ($kriteria->kewenangan_hasil === Kewenangan::SKPD
            && ! $kriteria->id_skpd_pelaksana) {
            throw new \RuntimeException(
                'Kriteria ini menghasilkan kewenangan SKPD, tetapi SKPD pelaksana belum diatur di kamus. '
                . 'Hubungi Bappeda untuk melengkapi data kriteria.'
            );
        }

        return $this->simpanKeputusan(
            $usulan,
            $kriteria->kewenangan_hasil,
            $kriteria->id_skpd_pelaksana,
            $kriteria->id,
            $operator,
            $catatan,
        );
    }

    /**
     * Operator override manual — tidak pakai kriteria, pilih langsung.
     * Wajib menyertakan alasan.
     */
    public function putuskanManual(
        Usulan $usulan,
        Kewenangan $kewenangan,
        User $operator,
        ?Skpd $skpd = null,
        ?string $alasan = null,
    ): UsulanKeputusanKewenangan {
        if (empty($alasan)) {
            throw new \InvalidArgumentException(
                'Override manual wajib menyertakan alasan.'
            );
        }

        if ($kewenangan === Kewenangan::SKPD && ! $skpd) {
            throw new \InvalidArgumentException(
                'Kewenangan SKPD wajib menentukan SKPD tujuan.'
            );
        }

        return $this->simpanKeputusan(
            $usulan,
            $kewenangan,
            $skpd?->id,
            null, // tidak ada kriteria
            $operator,
            $alasan,
        );
    }

    /**
     * Simpan keputusan ke database + update status usulan + audit.
     */
    private function simpanKeputusan(
        Usulan $usulan,
        Kewenangan $kewenangan,
        ?int $idSkpdTujuan,
        ?int $idKriteria,
        User $operator,
        ?string $catatan,
    ): UsulanKeputusanKewenangan {
        $statusLama = $usulan->status;

        // Tentukan status baru berdasarkan kewenangan
        $statusBaru = match ($kewenangan) {
            Kewenangan::KELURAHAN => StatusUsulan::KEWENANGAN_KELURAHAN,
            Kewenangan::KECAMATAN => StatusUsulan::KEWENANGAN_KECAMATAN,
            Kewenangan::SKPD => StatusUsulan::DITERUSKAN_KE_SKPD,
            Kewenangan::KOTA => StatusUsulan::MASUK_REKAP_KOTA,
        };

        // Simpan keputusan
        $keputusan = UsulanKeputusanKewenangan::create([
            'id_usulan' => $usulan->id,
            'id_item_kamus' => $usulan->id_item_kamus,
            'id_kriteria' => $idKriteria,
            'kewenangan' => $kewenangan->value,
            'id_skpd_tujuan' => $idSkpdTujuan,
            'diputuskan_oleh' => $operator->id,
            'diputuskan_pada' => now(),
            'catatan' => $catatan,
        ]);

        // Update status usulan
        $usulan->forceFill(['status' => $statusBaru])->save();

        // Catat riwayat
        \App\Models\RiwayatStatus::create([
            'id_usulan' => $usulan->id,
            'status_lama' => $statusLama->value,
            'status_baru' => $statusBaru->value,
            'aktor' => $operator->id,
            'waktu' => now(),
            'catatan' => $catatan,
        ]);

        // Audit
        $this->audit->log(
            \App\Enums\JenisAksi::UPDATE,
            EntitasAudit::USULAN,
            $usulan->id,
            ['status' => $statusLama->value],
            [
                'status' => $statusBaru->value,
                'kewenangan' => $kewenangan->value,
                'skpd_tujuan' => $idSkpdTujuan,
                'kriteria_id' => $idKriteria,
            ],
            $catatan ?? "Keputusan kewenangan: {$kewenangan->value}",
        );

        // Jika kewenangan = SKPD, otomatis buat penerusan
        if ($kewenangan === Kewenangan::SKPD && $idSkpdTujuan) {
            $skpd = Skpd::find($idSkpdTujuan);
            if ($skpd) {
                $this->penerusan->teruskan(
                    $usulan->fresh(),
                    $skpd,
                    $operator,
                    $catatan ?? 'Diteruskan otomatis setelah keputusan kewenangan',
                );
            }
        }

        return $keputusan;
    }

    // ============================================================
    // PEMBACAAN
    // ============================================================

    /**
     * Ambil keputusan kewenangan terakhir untuk usulan.
     */
    public function getKeputusanTerkini(Usulan $usulan): ?UsulanKeputusanKewenangan
    {
        return $usulan->keputusanKewenangan()
            ->orderByDesc('diputuskan_pada')
            ->first();
    }

    /**
     * Ambil semua riwayat keputusan kewenangan.
     */
    public function getRiwayat(Usulan $usulan): Collection
    {
        return $usulan->keputusanKewenangan()
            ->orderByDesc('diputuskan_pada')
            ->get();
    }

    // ============================================================
    // CEK PERWAL — UNTUK DISPLAY CROSS-CHECK
    // ============================================================

    /**
     * Cek apakah item kamus merujuk perwal yang aktif.
     * Mengembalikan informasi perwal yang relevan untuk ditampilkan ke operator.
     */
    public function cekPerwal(ItemKamusUsulan $item): array
    {
        $perwalAktif = \App\Models\PerwalKewenangan::query()
            ->where('aktif', true)
            ->orderByDesc('berlaku_mulai')
            ->first();

        $regulasiItem = $item->regulasi()
            ->orderByDesc('tahun')
            ->get();

        return [
            'perwal_aktif' => $perwalAktif ? [
                'versi' => $perwalAktif->versi,
                'nomor' => $perwalAktif->nomor,
                'tahun' => $perwalAktif->tahun,
                'tentang' => $perwalAktif->tentang,
                'berlaku_mulai' => $perwalAktif->berlaku_mulai,
            ] : null,
            'regulasi_item' => $regulasiItem->map(fn ($r) => [
                'jenis' => $r->jenis,
                'nomor' => $r->nomor,
                'tahun' => $r->tahun,
                'tentang' => $r->tentang,
                'keterangan' => $r->keterangan,
            ])->toArray(),
        ];
    }

    // ============================================================
    // VALIDASI
    // ============================================================

    private function validasiKriteriaMilikUsulan(
        Usulan $usulan,
        ItemKriteriaKewenangan $kriteria,
    ): void {
        if (! $usulan->id_item_kamus) {
            throw new \RuntimeException('Usulan belum memiliki item kamus.');
        }

        if ($kriteria->id_item !== $usulan->id_item_kamus) {
            throw new \InvalidArgumentException(
                'Kriteria yang dipilih bukan milik item kamus pada usulan ini.'
            );
        }

        if (! $kriteria->aktif) {
            throw new \InvalidArgumentException('Kriteria sudah tidak aktif.');
        }
    }
}