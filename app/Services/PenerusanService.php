<?php

namespace App\Services;

use App\Enums\AlasanPengembalian;
use App\Enums\AlasanPenolakan;
use App\Enums\EntitasAudit;
use App\Enums\JenisAksi;
use App\Enums\StatusTanggapan;
use App\Enums\StatusUsulan;
use App\Models\PenerusanSkpd;
use App\Models\PengajuanPerpanjangan;
use App\Models\Skpd;
use App\Models\Usulan;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PenerusanService
{
    public function __construct(
        private AuditService $audit,
        private SlaService $sla,
    ) {}

    // ============================================================
    // TERUSKAN KE SKPD
    // ============================================================

    /**
     * Buat record penerusan baru ke SKPD.
     * Otomatis set SLA deadline 14 hari.
     *
     * Jika sudah ada penerusan sebelumnya (re-routing), urutan otomatis naik.
     */
    public function teruskan(
        Usulan $usulan,
        Skpd $skpd,
        User $operator,
        ?string $catatan = null,
    ): PenerusanSkpd {
        // Cek: usulan harus berstatus DITERUSKAN_KE_SKPD
        if ($usulan->status !== StatusUsulan::DITERUSKAN_KE_SKPD) {
            throw new \RuntimeException(
                "Usulan harus berstatus DITERUSKAN_KE_SKPD, saat ini: {$usulan->status->value}."
            );
        }

        // Cek: tidak boleh ada penerusan aktif lain yang masih MENUNGGU
        $aktif = $this->getAktif($usulan);
        if ($aktif && $aktif->status_tanggapan === StatusTanggapan::MENUNGGU) {
            throw new \RuntimeException(
                'Usulan sudah punya penerusan yang masih MENUNGGU. '
                . 'Selesaikan atau kembalikan dulu sebelum meneruskan ke SKPD lain.'
            );
        }

        // Urutan: penerusan sebelumnya + 1
        $penerusanTerakhir = $usulan->penerusanSkpd()->orderByDesc('urutan')->first();
        $urutan = $penerusanTerakhir ? $penerusanTerakhir->urutan + 1 : 1;

        $penerusan = DB::transaction(function () use ($usulan, $skpd, $urutan, $penerusanTerakhir) {
            $penerusan = PenerusanSkpd::create([
                'id_usulan' => $usulan->id,
                'id_skpd' => $skpd->id,
                'urutan' => $urutan,
                'id_penerusan_induk' => $penerusanTerakhir?->id,
                'tanggal_terus' => now(),
                'status_tanggapan' => StatusTanggapan::MENUNGGU->value,
            ]);

            // Set SLA (14 hari dari sekarang)
            $this->sla->setDeadlinePenerusan($penerusan);

            return $penerusan;
        });

        // Audit
        $this->audit->log(
            JenisAksi::UPDATE,
            EntitasAudit::PENERUSAN_SKPD,
            $penerusan->id,
            null,
            [
                'id_skpd' => $skpd->id,
                'nama_skpd' => $skpd->nama,
                'urutan' => $urutan,
                'sla_deadline' => $penerusan->sla_deadline?->toIso8601String(),
            ],
            $catatan ?? "Diteruskan ke {$skpd->nama}",
        );

        return $penerusan->fresh();
    }

    // ============================================================
    // TANGGAPAN SKPD
    // ============================================================

    /**
     * SKPD menanggapi dengan tindak lanjut.
     * Status usulan berubah menjadi DITINDAKLANJUTI.
     * Bukti dukung wajib diunggah terpisah (via BuktiDukungService) setelah ini.
     */
    public function tanggapiTindakLanjut(
        PenerusanSkpd $penerusan,
        string $uraian,
        User $operator,
    ): PenerusanSkpd {
        $this->validasiMasihMenunggu($penerusan);

        $usulan = $penerusan->usulan;
        $statusLama = $usulan->status;

        DB::transaction(function () use ($penerusan, $uraian, $usulan, $statusLama, $operator) {
            $penerusan->forceFill([
                'status_tanggapan' => StatusTanggapan::DITINDAKLANJUTI->value,
                'tanggal_tanggapan' => now(),
                'uraian_tanggapan' => $uraian,
            ])->save();

            $usulan->forceFill(['status' => StatusUsulan::DITINDAKLANJUTI])->save();

            \App\Models\RiwayatStatus::create([
                'id_usulan' => $usulan->id,
                'status_lama' => $statusLama->value,
                'status_baru' => StatusUsulan::DITINDAKLANJUTI->value,
                'aktor' => $operator->id,
                'waktu' => now(),
                'catatan' => 'SKPD menanggapi dengan tindak lanjut',
            ]);

            // Set SLA Bappeda untuk verifikasi bukti (7 hari)
            $this->sla->setDeadlineUsulan($usulan, StatusUsulan::DITINDAKLANJUTI);
        });

        $this->audit->log(
            JenisAksi::UPDATE,
            EntitasAudit::PENERUSAN_SKPD,
            $penerusan->id,
            ['status_tanggapan' => StatusTanggapan::MENUNGGU->value],
            [
                'status_tanggapan' => StatusTanggapan::DITINDAKLANJUTI->value,
                'uraian' => $uraian,
            ],
            'SKPD menanggapi dengan tindak lanjut',
        );

        return $penerusan->fresh();
    }

    /**
     * SKPD menanggapi tetapi belum/tidak menindaklanjuti.
     * Status usulan berubah menjadi DITANGGAPI_BELUM_TINDAK.
     */
    public function tanggapiTanpaTindak(
        PenerusanSkpd $penerusan,
        string $uraian,
        User $operator,
    ): PenerusanSkpd {
        $this->validasiMasihMenunggu($penerusan);

        $usulan = $penerusan->usulan;
        $statusLama = $usulan->status;

        DB::transaction(function () use ($penerusan, $uraian, $usulan, $statusLama, $operator) {
            $penerusan->forceFill([
                'status_tanggapan' => StatusTanggapan::DITANGGAPI->value,
                'tanggal_tanggapan' => now(),
                'uraian_tanggapan' => $uraian,
            ])->save();

            $usulan->forceFill(['status' => StatusUsulan::DITANGGAPI_BELUM_TINDAK])->save();

            \App\Models\RiwayatStatus::create([
                'id_usulan' => $usulan->id,
                'status_lama' => $statusLama->value,
                'status_baru' => StatusUsulan::DITANGGAPI_BELUM_TINDAK->value,
                'aktor' => $operator->id,
                'waktu' => now(),
                'catatan' => 'SKPD menanggapi tanpa tindak lanjut',
            ]);

            // Set SLA Bappeda untuk keputusan (7 hari)
            $this->sla->setDeadlineUsulan($usulan, StatusUsulan::DITANGGAPI_BELUM_TINDAK);
        });

        $this->audit->log(
            JenisAksi::UPDATE,
            EntitasAudit::PENERUSAN_SKPD,
            $penerusan->id,
            ['status_tanggapan' => StatusTanggapan::MENUNGGU->value],
            [
                'status_tanggapan' => StatusTanggapan::DITANGGAPI->value,
                'uraian' => $uraian,
            ],
            'SKPD menanggapi tanpa tindak lanjut',
        );

        return $penerusan->fresh();
    }

    // ============================================================
    // PENOLAKAN SKPD
    // ============================================================

    /**
     * SKPD menolak usulan. Wajib alasan + saran SKPD pengganti (jika bukan kewenangan).
     */
    public function tolak(
        PenerusanSkpd $penerusan,
        AlasanPenolakan $alasan,
        string $catatan,
        User $operator,
        ?Skpd $skpdSaran = null,
    ): PenerusanSkpd {
        $this->validasiMasihMenunggu($penerusan);

        // Jika alasan BUKAN_KEWENANGAN, wajib saran SKPD
        if ($alasan === AlasanPenolakan::BUKAN_KEWENANGAN && ! $skpdSaran) {
            throw new \InvalidArgumentException(
                'Penolakan dengan alasan BUKAN_KEWENANGAN wajib menyertakan saran SKPD pengganti.'
            );
        }

        $usulan = $penerusan->usulan;
        $statusLama = $usulan->status;

        DB::transaction(function () use ($penerusan, $alasan, $catatan, $skpdSaran, $usulan, $statusLama, $operator) {
            $penerusan->forceFill([
                'status_tanggapan' => StatusTanggapan::DITOLAK->value,
                'tanggal_tanggapan' => now(),
                'alasan_penolakan' => $alasan->value,
                'catatan_penolakan' => $catatan,
                'id_skpd_saran' => $skpdSaran?->id,
            ])->save();

            $usulan->forceFill(['status' => StatusUsulan::DITOLAK_SKPD])->save();

            \App\Models\RiwayatStatus::create([
                'id_usulan' => $usulan->id,
                'status_lama' => $statusLama->value,
                'status_baru' => StatusUsulan::DITOLAK_SKPD->value,
                'aktor' => $operator->id,
                'waktu' => now(),
                'catatan' => "SKPD menolak: {$alasan->value}",
            ]);

            // Set SLA Bappeda untuk verifikasi penolakan (7 hari)
            $this->sla->setDeadlineUsulan($usulan, StatusUsulan::DITOLAK_SKPD);
        });

        $this->audit->log(
            JenisAksi::TOLAK,
            EntitasAudit::PENERUSAN_SKPD,
            $penerusan->id,
            null,
            [
                'alasan' => $alasan->value,
                'catatan' => $catatan,
                'skpd_saran' => $skpdSaran?->nama,
            ],
            "SKPD menolak: {$alasan->value}",
        );

        // AUTO-CANCEL PERPANJANGAN YANG MASIH PENDING
        $penerusan->pengajuanPerpanjangan()
            ->whereNull('disetujui')
            ->update([
                'disetujui'       => false,
                'disetujui_oleh'  => $operator->id, // <-- Menggunakan $operator
                'disetujui_pada'  => now(),
                'catatan_bappeda' => 'Dibatalkan otomatis karena SKPD menolak usulan.',
            ]);

        return $penerusan->fresh(); // <-- TAMBAHKAN BARIS INI
    }

    // ============================================================
    // PENGEMBALIAN KE KECAMATAN
    // ============================================================

    /**
     * SKPD mengembalikan usulan ke kecamatan (salah kirim, kategori salah, dst).
     * Timer SKPD berhenti.
     */
    public function kembalikan(
        PenerusanSkpd $penerusan,
        AlasanPengembalian $alasan,
        string $catatan,
        User $operator,
    ): PenerusanSkpd {
        $this->validasiMasihMenunggu($penerusan);

        $usulan = $penerusan->usulan;
        $statusLama = $usulan->status;

        DB::transaction(function () use ($penerusan, $alasan, $catatan, $usulan, $statusLama, $operator) {
            $penerusan->forceFill([
                'status_tanggapan' => StatusTanggapan::DIKEMBALIKAN->value,
                'tanggal_tanggapan' => now(),
                'dikembalikan_pada' => now(),
                'alasan_pengembalian' => $alasan->value,
                'catatan_pengembalian' => $catatan,
            ])->save();

            $usulan->forceFill(['status' => StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN])->save();

            \App\Models\RiwayatStatus::create([
                'id_usulan' => $usulan->id,
                'status_lama' => $statusLama->value,
                'status_baru' => StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value,
                'aktor' => $operator->id,
                'waktu' => now(),
                'catatan' => "SKPD mengembalikan: {$alasan->value}",
            ]);
        });

        $this->audit->log(
            JenisAksi::KEMBALIKAN,
            EntitasAudit::PENERUSAN_SKPD,
            $penerusan->id,
            null,
            [
                'alasan' => $alasan->value,
                'catatan' => $catatan,
            ],
            "SKPD mengembalikan: {$alasan->value}",
        );

        return $penerusan->fresh();
    }

    // ============================================================
    // PERPANJANGAN SLA
    // ============================================================

    /**
     * SKPD mengajukan perpanjangan SLA.
     * Wajib sebelum SLA habis.
     */
    public function ajukanPerpanjangan(
        PenerusanSkpd $penerusan,
        string $alasan,
        User $operator,
    ): PengajuanPerpanjangan {
        $this->validasiMasihMenunggu($penerusan);

        // Cek SLA belum lewat
        if ($this->sla->isLewatSla($penerusan->sla_deadline)) {
            throw new \RuntimeException(
                'SLA sudah habis. Perpanjangan hanya bisa diajukan sebelum deadline.'
            );
        }

        // Cek maks perpanjangan
        $konfigurasi = $penerusan->usulan?->konfigurasiSiklus;
        $maks = $konfigurasi?->maks_perpanjangan ?? 1;

        $sudahDisetujui = $penerusan->pengajuanPerpanjangan()
            ->where('disetujui', true)
            ->count();

        if ($sudahDisetujui >= $maks) {
            throw new \RuntimeException(
                "Batas maksimum perpanjangan ({$maks}x) sudah tercapai."
            );
        }

        // Cek tidak ada pengajuan yang belum diputuskan
        $pending = $penerusan->pengajuanPerpanjangan()
            ->whereNull('disetujui')
            ->exists();

        if ($pending) {
            throw new \RuntimeException(
                'Sudah ada pengajuan perpanjangan yang menunggu keputusan Bappeda.'
            );
        }

        $pengajuan = PengajuanPerpanjangan::create([
            'id_penerusan' => $penerusan->id,
            'alasan' => $alasan,
            'diajukan_oleh' => $operator->id,
            'diajukan_pada' => now(),
        ]);

        $this->audit->log(
            JenisAksi::PERPANJANGAN,
            EntitasAudit::PENERUSAN_SKPD,
            $penerusan->id,
            null,
            ['alasan' => $alasan, 'status' => 'DIAJUKAN'],
            'SKPD mengajukan perpanjangan SLA',
        );

        return $pengajuan;
    }

    /**
     * Bappeda menyetujui perpanjangan.
     * Timer SLA diperpanjang sesuai konfigurasi (default 3 hari).
     */
    public function setujuiPerpanjangan(
        PengajuanPerpanjangan $pengajuan,
        User $bappeda,
        ?string $catatan = null,
    ): PengajuanPerpanjangan {
        if ($pengajuan->disetujui !== null) {
            throw new \RuntimeException('Pengajuan sudah diputuskan sebelumnya.');
        }

        $penerusan = $pengajuan->penerusan;

        DB::transaction(function () use ($pengajuan, $penerusan, $bappeda, $catatan) {
            $pengajuan->forceFill([
                'disetujui' => true,
                'disetujui_oleh' => $bappeda->id,
                'disetujui_pada' => now(),
                'catatan_bappeda' => $catatan,
            ])->save();

            // Set deadline perpanjangan
            $this->sla->setDeadlinePenerusan($penerusan, perpanjangan: true);
        });

        $this->audit->log(
            JenisAksi::PERPANJANGAN,
            EntitasAudit::PENERUSAN_SKPD,
            $penerusan->id,
            null,
            ['status' => 'DISETUJUI', 'disetujui_oleh' => $bappeda->id],
            $catatan ?? 'Bappeda menyetujui perpanjangan',
        );

        return $pengajuan->fresh();
    }

    /**
     * Bappeda menolak perpanjangan.
     */
    public function tolakPerpanjangan(
        PengajuanPerpanjangan $pengajuan,
        User $bappeda,
        ?string $catatan = null,
    ): PengajuanPerpanjangan {
        if ($pengajuan->disetujui !== null) {
            throw new \RuntimeException('Pengajuan sudah diputuskan sebelumnya.');
        }

        $pengajuan->forceFill([
            'disetujui' => false,
            'disetujui_oleh' => $bappeda->id,
            'disetujui_pada' => now(),
            'catatan_bappeda' => $catatan,
        ])->save();

        $this->audit->log(
            JenisAksi::PERPANJANGAN,
            EntitasAudit::PENERUSAN_SKPD,
            $pengajuan->penerusan->id,
            null,
            ['status' => 'DITOLAK', 'disetujui_oleh' => $bappeda->id],
            $catatan ?? 'Bappeda menolak perpanjangan',
        );

        return $pengajuan->fresh();
    }

    // ============================================================
    // PEMBACAAN
    // ============================================================

    /**
     * Penerusan aktif (yang masih berjalan) untuk usulan.
     */
    public function getAktif(Usulan $usulan): ?PenerusanSkpd
    {
        return $usulan->penerusanSkpd()
            ->whereIn('status_tanggapan', [
                StatusTanggapan::MENUNGGU->value,
                StatusTanggapan::LEWAT_SLA->value,
            ])
            ->orderByDesc('urutan')
            ->first();
    }

    /**
     * Semua penerusan untuk usulan (untuk re-routing / riwayat).
     */
    public function getRiwayat(Usulan $usulan): Collection
    {
        return $usulan->penerusanSkpd()->orderBy('urutan')->get();
    }

    /**
     * Penerusan yang menunggu tanggapan untuk SKPD tertentu (dashboard SKPD).
     */
    public function getAntreanSkpd(Skpd $skpd): Collection
    {
        return PenerusanSkpd::query()
            ->where('id_skpd', $skpd->id)
            ->where('status_tanggapan', StatusTanggapan::MENUNGGU->value)
            ->orderBy('sla_deadline')
            ->get();
    }

    // ============================================================
    // VALIDASI
    // ============================================================

    private function validasiMasihMenunggu(PenerusanSkpd $penerusan): void
    {
        // Terima MENUNGGU (normal) dan LEWAT_SLA (keterlambatan bukan alasan tidak bisa ditanggapi)
        if (! in_array($penerusan->status_tanggapan, [
            StatusTanggapan::MENUNGGU,
            StatusTanggapan::LEWAT_SLA,
        ], true)) {
            throw new \RuntimeException(
                "Penerusan sudah ditanggapi (status: {$penerusan->status_tanggapan->value}). "
                . 'Tidak bisa diubah lagi.'
            );
        }
    }
}