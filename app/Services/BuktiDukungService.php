<?php

namespace App\Services;

use App\Enums\EntitasAudit;
use App\Enums\HasilVerifikasiBappeda;
use App\Enums\JenisAksi;
use App\Enums\JenisVerifikasiBappeda;
use App\Enums\StatusTanggapan;
use App\Enums\StatusUsulan;
use App\Enums\StatusVerifikasiBukti;
use App\Models\BuktiDukung;
use App\Models\PenerusanSkpd;
use App\Models\User;
use App\Models\VerifikasiBappeda;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BuktiDukungService
{
    public function __construct(
        private AuditService $audit,
        private SlaService $sla,
    ) {}

    // ============================================================
    // UNGGAH BUKTI
    // ============================================================

    /**
     * Unggah bukti dukung baru (versi otomatis naik).
     *
     * Versi 1: bukti pertama setelah SKPD tanggapi tindak lanjut.
     * Versi 2+: perbaikan setelah Bappeda minta perbaikan.
     */
    public function unggah(
        PenerusanSkpd $penerusan,
        string $jenisFile,
        string $path,
        ?string $keterangan,
        User $operator,
    ): BuktiDukung {
        $usulan = $penerusan->usulan;

        // Validasi: penerusan harus sudah DITINDAKLANJUTI
        if ($penerusan->status_tanggapan !== StatusTanggapan::DITINDAKLANJUTI) {
            throw new \RuntimeException(
                "Penerusan harus berstatus DITINDAKLANJUTI. "
                . "Saat ini: {$penerusan->status_tanggapan->value}."
            );
        }

        // Cek jumlah perbaikan
        $versiTerakhir = $this->getVersiTerbaru($penerusan);
        $versiBaru = $versiTerakhir ? $versiTerakhir->versi + 1 : 1;
        $jumlahPerbaikan = $versiBaru - 1;

        $konfigurasi = $usulan?->konfigurasiSiklus;
        $maksPerbaikan = $konfigurasi?->maks_perbaikan_bukti ?? 1;

        if ($jumlahPerbaikan > $maksPerbaikan) {
            throw new \RuntimeException(
                "Batas maksimum perbaikan bukti ({$maksPerbaikan}x) sudah tercapai."
            );
        }

        // Validasi: file harus ada (bisa dicek di luar service, ini opsional)
        if (empty($path)) {
            throw new \InvalidArgumentException('Path file bukti wajib diisi.');
        }

        return DB::transaction(function () use (
            $penerusan, $usulan, $jenisFile, $path, $keterangan, $operator, $versiBaru, $jumlahPerbaikan
        ) {
            // Buat bukti dukung
            $bukti = BuktiDukung::create([
                'id_penerusan' => $penerusan->id,
                'versi' => $versiBaru,
                'jenis_file' => $jenisFile,
                'path' => $path,
                'keterangan' => $keterangan,
                'uploaded_by' => $operator->id,
                'uploaded_at' => now(),
                'status_verifikasi' => StatusVerifikasiBukti::MENUNGGU->value,
            ]);

            // Buat record verifikasi Bappeda (menunggu)
            $slaDeadline = $this->sla->hitungDeadline(
                'VERIFIKASI_BAPPEDA',
                $usulan?->konfigurasiSiklus
            );

            VerifikasiBappeda::create([
                'id_usulan' => $usulan->id,
                'id_penerusan' => $penerusan->id,
                'id_bukti_dukung' => $bukti->id,
                'jenis' => JenisVerifikasiBappeda::BUKTI->value,
                'sla_deadline' => $slaDeadline,
                'hasil' => null,
            ]);

            // Jika ini perbaikan, ubah status usulan kembali ke DITINDAKLANJUTI
            if ($jumlahPerbaikan > 0) {
                $statusLama = $usulan->status;
                $usulan->forceFill(['status' => StatusUsulan::DITINDAKLANJUTI])->save();

                \App\Models\RiwayatStatus::create([
                    'id_usulan' => $usulan->id,
                    'status_lama' => $statusLama->value,
                    'status_baru' => StatusUsulan::DITINDAKLANJUTI->value,
                    'aktor' => $operator->id,
                    'waktu' => now(),
                    'catatan' => "Bukti dukung versi {$versiBaru} diunggah sebagai perbaikan",
                ]);

                // Set SLA verifikasi Bappeda ulang
                $this->sla->setDeadlineUsulan($usulan, StatusUsulan::DITINDAKLANJUTI);
            }

            $this->audit->log(
                JenisAksi::UPDATE,
                EntitasAudit::BUKTI_DUKUNG,
                $bukti->id,
                null,
                [
                    'versi' => $versiBaru,
                    'jenis_file' => $jenisFile,
                    'path' => $path,
                    'adalah_perbaikan' => $jumlahPerbaikan > 0,
                ],
                $jumlahPerbaikan > 0
                    ? "Perbaikan bukti versi {$versiBaru}"
                    : "Bukti dukung pertama diunggah",
            );

            return $bukti->fresh();
        });
    }

    // ============================================================
    // VERIFIKASI BAPPEDA
    // ============================================================

    /**
     * Bappeda memvalidasi bukti dukung.
     * Usulan tidak otomatis SELESAI — Bappeda yang memutuskan kapan selesai.
     */
    public function verifikasiValid(
        BuktiDukung $bukti,
        User $bappeda,
        ?string $catatan = null,
    ): BuktiDukung {
        $this->validasiMenungguVerifikasi($bukti);

        $verifikasi = $this->getVerifikasiPending($bukti);

        DB::transaction(function () use ($bukti, $verifikasi, $bappeda, $catatan) {
            $bukti->forceFill([
                'status_verifikasi' => StatusVerifikasiBukti::VALID->value,
                'catatan_verifikasi' => $catatan,
            ])->save();

            if ($verifikasi) {
                $verifikasi->forceFill([
                    'hasil' => HasilVerifikasiBappeda::VALID->value,
                    'catatan' => $catatan,
                    'diverifikasi_oleh' => $bappeda->id,
                    'diverifikasi_pada' => now(),
                ])->save();
            }
        });

        $this->audit->log(
            JenisAksi::VERIFIKASI,
            EntitasAudit::BUKTI_DUKUNG,
            $bukti->id,
            null,
            ['hasil' => 'VALID', 'versi' => $bukti->versi],
            $catatan ?? 'Bukti dukung divalidasi',
        );

        return $bukti->fresh();
    }

    /**
     * Bappeda minta perbaikan bukti.
     * Hanya boleh sekali (sesuai konfigurasi maks_perbaikan_bukti).
     */
    public function verifikasiPerluPerbaikan(
        BuktiDukung $bukti,
        User $bappeda,
        string $catatan,
    ): BuktiDukung {
        $this->validasiMenungguVerifikasi($bukti);

        if (empty($catatan)) {
            throw new \InvalidArgumentException(
                'Catatan perbaikan wajib diisi agar SKPD tahu apa yang perlu diperbaiki.'
            );
        }

        $penerusan = $bukti->penerusan;
        $usulan = $penerusan->usulan;
        $konfigurasi = $usulan?->konfigurasiSiklus;
        $maksPerbaikan = $konfigurasi?->maks_perbaikan_bukti ?? 1;

        // Cek: jumlah perbaikan yang sudah dilakukan
        $jumlahPerbaikan = $this->getJumlahPerbaikan($penerusan);

        if ($jumlahPerbaikan >= $maksPerbaikan) {
            throw new \RuntimeException(
                "Batas maksimum perbaikan ({$maksPerbaikan}x) sudah tercapai. "
                . 'Pilih VALID atau TIDAK_VALID.'
            );
        }

        $verifikasi = $this->getVerifikasiPending($bukti);
        $statusLama = $usulan->status;

        DB::transaction(function () use (
            $bukti, $verifikasi, $bappeda, $catatan,
            $usulan, $statusLama
        ) {
            $bukti->forceFill([
                'status_verifikasi' => StatusVerifikasiBukti::PERLU_PERBAIKAN->value,
                'catatan_verifikasi' => $catatan,
            ])->save();

            if ($verifikasi) {
                $verifikasi->forceFill([
                    'hasil' => HasilVerifikasiBappeda::PERLU_PERBAIKAN->value,
                    'catatan' => $catatan,
                    'diverifikasi_oleh' => $bappeda->id,
                    'diverifikasi_pada' => now(),
                ])->save();
            }

            // Update status usulan
            $usulan->forceFill(['status' => StatusUsulan::BUKTI_PERLU_PERBAIKAN])->save();

            \App\Models\RiwayatStatus::create([
                'id_usulan' => $usulan->id,
                'status_lama' => $statusLama->value,
                'status_baru' => StatusUsulan::BUKTI_PERLU_PERBAIKAN->value,
                'aktor' => $bappeda->id,
                'waktu' => now(),
                'catatan' => "Bappeda minta perbaikan: {$catatan}",
            ]);

            // Set SLA perbaikan (5 hari)
            $this->sla->setDeadlineUsulan($usulan, StatusUsulan::BUKTI_PERLU_PERBAIKAN);
        });

        $this->audit->log(
            JenisAksi::VERIFIKASI,
            EntitasAudit::BUKTI_DUKUNG,
            $bukti->id,
            null,
            ['hasil' => 'PERLU_PERBAIKAN', 'versi' => $bukti->versi],
            $catatan,
        );

        return $bukti->fresh();
    }

    /**
     * Bappeda menyatakan bukti tidak valid.
     * Usulan otomatis LEWAT_SLA (masuk Rekap Kota).
     */
    public function verifikasiTidakValid(
        BuktiDukung $bukti,
        User $bappeda,
        string $catatan,
    ): BuktiDukung {
        $this->validasiMenungguVerifikasi($bukti);

        if (empty($catatan)) {
            throw new \InvalidArgumentException(
                'Catatan wajib diisi untuk menjelaskan alasan tidak valid.'
            );
        }

        $penerusan = $bukti->penerusan;
        $usulan = $penerusan->usulan;
        $verifikasi = $this->getVerifikasiPending($bukti);
        $statusLama = $usulan->status;

        DB::transaction(function () use (
            $bukti, $verifikasi, $bappeda, $catatan,
            $usulan, $statusLama
        ) {
            $bukti->forceFill([
                'status_verifikasi' => StatusVerifikasiBukti::TIDAK_VALID->value,
                'catatan_verifikasi' => $catatan,
            ])->save();

            if ($verifikasi) {
                $verifikasi->forceFill([
                    'hasil' => HasilVerifikasiBappeda::TIDAK_VALID->value,
                    'catatan' => $catatan,
                    'diverifikasi_oleh' => $bappeda->id,
                    'diverifikasi_pada' => now(),
                ])->save();
            }

            // Usulan → LEWAT_SLA
            $usulan->forceFill([
                'status' => StatusUsulan::LEWAT_SLA,
                'sla_deadline' => null,
            ])->save();

            \App\Models\RiwayatStatus::create([
                'id_usulan' => $usulan->id,
                'status_lama' => $statusLama->value,
                'status_baru' => StatusUsulan::LEWAT_SLA->value,
                'aktor' => $bappeda->id,
                'waktu' => now(),
                'catatan' => "Bukti tidak valid: {$catatan}",
            ]);
        });

        $this->audit->log(
            JenisAksi::VERIFIKASI,
            EntitasAudit::BUKTI_DUKUNG,
            $bukti->id,
            null,
            ['hasil' => 'TIDAK_VALID', 'versi' => $bukti->versi],
            $catatan,
        );

        return $bukti->fresh();
    }

    // ============================================================
    // PEMBACAAN
    // ============================================================

    /**
     * Ambil bukti versi terbaru untuk sebuah penerusan.
     */
    public function getVersiTerbaru(PenerusanSkpd $penerusan): ?BuktiDukung
    {
        return $penerusan->buktiDukung()
            ->orderByDesc('versi')
            ->first();
    }

    /**
     * Semua versi bukti untuk penerusan (untuk timeline).
     */
    public function getRiwayat(PenerusanSkpd $penerusan): Collection
    {
        return $penerusan->buktiDukung()->orderBy('versi')->get();
    }

    /**
     * Bukti yang menunggu verifikasi Bappeda.
     */
    public function getPendingVerifikasi(): Collection
    {
        return BuktiDukung::query()
            ->where('status_verifikasi', StatusVerifikasiBukti::MENUNGGU->value)
            ->orderBy('uploaded_at')
            ->get();
    }

    /**
     * Hitung berapa kali perbaikan sudah dilakukan untuk penerusan.
     */
    public function getJumlahPerbaikan(PenerusanSkpd $penerusan): int
    {
        $jumlahVersi = $penerusan->buktiDukung()->count();
        return max(0, $jumlahVersi - 1); // versi 1 = bukan perbaikan
    }

    /**
     * Apakah SKPD masih boleh unggah perbaikan.
     */
    public function bisaUnggahPerbaikan(PenerusanSkpd $penerusan): bool
    {
        $versiTerakhir = $this->getVersiTerbaru($penerusan);

        if (! $versiTerakhir) {
            return true; // belum pernah unggah
        }

        if ($versiTerakhir->status_verifikasi !== StatusVerifikasiBukti::PERLU_PERBAIKAN) {
            return false;
        }

        $konfigurasi = $penerusan->usulan?->konfigurasiSiklus;
        $maksPerbaikan = $konfigurasi?->maks_perbaikan_bukti ?? 1;
        $jumlahPerbaikan = $this->getJumlahPerbaikan($penerusan);

        return $jumlahPerbaikan < $maksPerbaikan;
    }

    // ============================================================
    // HELPER PRIVAT
    // ============================================================

    private function validasiMenungguVerifikasi(BuktiDukung $bukti): void
    {
        if ($bukti->status_verifikasi !== StatusVerifikasiBukti::MENUNGGU) {
            throw new \RuntimeException(
                "Bukti sudah diverifikasi (status: {$bukti->status_verifikasi->value}). "
                . 'Tidak bisa diubah lagi.'
            );
        }
    }

    private function getVerifikasiPending(BuktiDukung $bukti): ?VerifikasiBappeda
    {
        return VerifikasiBappeda::query()
            ->where('id_bukti_dukung', $bukti->id)
            ->whereNull('hasil')
            ->first();
    }
}