<?php

namespace App\Services;

use App\Enums\AlasanPengembalian;
use App\Enums\AlasanPenolakan;
use App\Enums\EntitasAudit;
use App\Enums\JenisAksi;
use App\Enums\JenisNotifikasi;
use App\Enums\Role;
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
        private NotifikasiService $notifikasi,
    ) {}

    // ============================================================
    // HELPER: Format Teks Enum agar Rapi
    // ============================================================
    private function getAlasanPengembalianText(AlasanPengembalian $alasan): string
    {
        return match($alasan) {
            AlasanPengembalian::SALAH_KIRIM_SKPD => 'Salah Kirim SKPD',
            AlasanPengembalian::KATEGORI_TIDAK_SESUAI => 'Kategori Tidak Sesuai',
            AlasanPengembalian::BUKAN_KEWENANGAN_SKPD => 'Bukan Kewenangan SKPD',
            AlasanPengembalian::LAINNYA => 'Lainnya',
            default => ucwords(strtolower(str_replace('_', ' ', $alasan->value))),
        };
    }

    // ============================================================
    // TERUSKAN KE SKPD
    // ============================================================

    public function teruskan(
        Usulan $usulan,
        Skpd $skpd,
        User $operator,
        ?string $catatan = null,
    ): PenerusanSkpd {
        if ($usulan->status !== StatusUsulan::DITERUSKAN_KE_SKPD) {
            throw new \RuntimeException(
                "Usulan harus berstatus DITERUSKAN_KE_SKPD, saat ini: {$usulan->status->value}."
            );
        }

        $aktif = $this->getAktif($usulan);
        if ($aktif && $aktif->status_tanggapan === StatusTanggapan::MENUNGGU) {
            throw new \RuntimeException(
                'Usulan sudah punya penerusan yang masih MENUNGGU. '
                . 'Selesaikan atau kembalikan dulu sebelum meneruskan ke SKPD lain.'
            );
        }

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

            $this->sla->setDeadlinePenerusan($penerusan);

            return $penerusan;
        });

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

        // ✅ Kirim Notifikasi ke SKPD + URL
        try {
            $operators = User::where('role', Role::OP_SKPD->value)
                ->where('id_skpd', $skpd->id)
                ->where('aktif', true)
                ->get();

            foreach ($operators as $op) {
                $this->notifikasi->kirim(
                    jenis: JenisNotifikasi::USULAN_DITERUSKAN_KE_SKPD,
                    user: $op,
                    usulan: $usulan->fresh(),
                    data: [
                        'kode_ayo' => $usulan->kode_ayo,
                        'skpd_nama' => $skpd->nama,
                        'sla_hari' => 14,
                    ],
                    url: route('operator.skpd.detail', $penerusan->id)
                );
            }
        } catch (\Throwable $e) {
            \Log::warning('Gagal kirim notifikasi ke SKPD: ' . $e->getMessage());
        }

        return $penerusan->fresh();
    }

    // ============================================================
    // TANGGAPAN SKPD
    // ============================================================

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

        // Notifikasi ke Bappeda
        try {
            $this->notifikasi->kirimKeRole(
                JenisNotifikasi::USULAN_DITINDAKLANJUTI,
                Role::BAPPEDA->value,
                $usulan->fresh(),
                ['kode_ayo' => $usulan->kode_ayo],
                url: route('operator.bappeda.verifikasi-bukti')
            );
        } catch (\Throwable $e) {
            \Log::warning('Gagal kirim notifikasi ke Bappeda: ' . $e->getMessage());
        }

        return $penerusan->fresh();
    }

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

        // Notifikasi ke Bappeda
        try {
            $this->notifikasi->kirimKeRole(
                JenisNotifikasi::USULAN_DITINDAKLANJUTI,
                Role::BAPPEDA->value,
                $usulan->fresh(),
                ['kode_ayo' => $usulan->kode_ayo],
                url: route('operator.bappeda.verifikasi-bukti')
            );
        } catch (\Throwable $e) {
            \Log::warning('Gagal kirim notifikasi ke Bappeda: ' . $e->getMessage());
        }

        return $penerusan->fresh();
    }

    // ============================================================
    // PENOLAKAN SKPD
    // ============================================================

    public function tolak(
        PenerusanSkpd $penerusan,
        AlasanPenolakan $alasan,
        string $catatan,
        User $operator,
        ?Skpd $skpdSaran = null,
    ): PenerusanSkpd {
        $this->validasiMasihMenunggu($penerusan);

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
                'catatan' => "SKPD menolak: " . ucwords(strtolower(str_replace('_', ' ', $alasan->value))),
            ]);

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

        $penerusan->pengajuanPerpanjangan()
            ->whereNull('disetujui')
            ->update([
                'disetujui'       => false,
                'disetujui_oleh'  => $operator->id,
                'disetujui_pada'  => now(),
                'catatan_bappeda' => 'Dibatalkan otomatis karena SKPD menolak usulan.',
            ]);

        // Notifikasi ke Bappeda
        try {
            $this->notifikasi->kirimKeRole(
                JenisNotifikasi::USULAN_DITOLAK,
                Role::BAPPEDA->value,
                $usulan->fresh(),
                [
                    'kode_ayo' => $usulan->kode_ayo, 
                    'alasan' => ucwords(strtolower(str_replace('_', ' ', $alasan->value)))
                ],
                url: route('operator.bappeda.verifikasi-penolakan')
            );
        } catch (\Throwable $e) {
            \Log::warning('Gagal kirim notifikasi ke Bappeda: ' . $e->getMessage());
        }

        return $penerusan->fresh();
    }

    // ============================================================
    // PENGEMBALIAN KE KECAMATAN
    // ============================================================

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
                'catatan' => "SKPD mengembalikan: " . $this->getAlasanPengembalianText($alasan) . ". Catatan: " . $catatan,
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

        // ✅ Notifikasi ke Kecamatan
        try {
            $usulan->load('wilayah.induk');
            $kecamatanId = $usulan->wilayah?->induk?->id;
            if ($kecamatanId) {
                $this->notifikasi->kirimKeRole(
                    JenisNotifikasi::USULAN_DIKEMBALIKAN,
                    Role::OP_KECAMATAN->value,
                    $usulan->fresh(),
                    [
                        'kode_ayo' => $usulan->kode_ayo, 
                        'alasan' => $this->getAlasanPengembalianText($alasan)
                    ],
                    idWilayah: $kecamatanId,
                    url: route('operator.kecamatan.detail', $usulan->id)
                );
            }
        } catch (\Throwable $e) {
            \Log::warning('Gagal kirim notifikasi ke Kecamatan: ' . $e->getMessage());
        }

        return $penerusan->fresh();
    }

    // ============================================================
    // PERPANJANGAN SLA
    // ============================================================

    public function ajukanPerpanjangan(
        PenerusanSkpd $penerusan,
        string $alasan,
        User $operator,
    ): PengajuanPerpanjangan {
        $this->validasiMasihMenunggu($penerusan);

        if ($this->sla->isLewatSla($penerusan->sla_deadline)) {
            throw new \RuntimeException(
                'SLA sudah habis. Perpanjangan hanya bisa diajukan sebelum deadline.'
            );
        }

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

        // Notifikasi ke Bappeda
        try {
            $this->notifikasi->kirimKeRole(
                JenisNotifikasi::PERPANJANGAN_DIAJUKAN,
                Role::BAPPEDA->value,
                $penerusan->usulan,
                ['kode_ayo' => $penerusan->usulan->kode_ayo, 'alasan' => $alasan],
                url: route('operator.bappeda.verifikasi-perpanjangan')
            );
        } catch (\Throwable $e) {
            \Log::warning('Gagal kirim notifikasi ke Bappeda: ' . $e->getMessage());
        }

        return $pengajuan;
    }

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

        // Notifikasi ke SKPD
        try {
            $this->notifikasi->kirimKeRole(
                JenisNotifikasi::PERPANJANGAN_DISETUJUI,
                Role::OP_SKPD->value,
                $penerusan->usulan,
                ['kode_ayo' => $penerusan->usulan->kode_ayo, 'sla_hari' => 3],
                idSkpd: $penerusan->id_skpd,
                url: route('operator.skpd.detail', $penerusan->id)
            );
        } catch (\Throwable $e) {
            \Log::warning('Gagal kirim notifikasi ke SKPD: ' . $e->getMessage());
        }

        return $pengajuan->fresh();
    }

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

        // Notifikasi ke SKPD
        try {
            $this->notifikasi->kirimKeRole(
                JenisNotifikasi::PERPANJANGAN_DITOLAK,
                Role::OP_SKPD->value,
                $pengajuan->penerusan->usulan,
                ['kode_ayo' => $pengajuan->penerusan->usulan->kode_ayo, 'catatan' => $catatan ?? '-'],
                idSkpd: $pengajuan->penerusan->id_skpd,
                url: route('operator.skpd.detail', $pengajuan->penerusan->id)
            );
        } catch (\Throwable $e) {
            \Log::warning('Gagal kirim notifikasi ke SKPD: ' . $e->getMessage());
        }

        return $pengajuan->fresh();
    }

    // ============================================================
    // PEMBACAAN & VALIDASI (Ini yang sebelumnya hilang)
    // ============================================================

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

    public function getRiwayat(Usulan $usulan): Collection
    {
        return $usulan->penerusanSkpd()->orderBy('urutan')->get();
    }

    public function getAntreanSkpd(Skpd $skpd): Collection
    {
        return PenerusanSkpd::query()
            ->where('id_skpd', $skpd->id)
            ->where('status_tanggapan', StatusTanggapan::MENUNGGU->value)
            ->orderBy('sla_deadline')
            ->get();
    }

    private function validasiMasihMenunggu(PenerusanSkpd $penerusan): void
    {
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