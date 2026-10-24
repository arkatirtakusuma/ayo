<?php

namespace App\Services;

use App\Enums\StatusTanggapan;
use App\Enums\StatusUsulan;
use App\Models\KonfigurasiSiklus;
use App\Models\PenerusanSkpd;
use App\Models\Usulan;
use App\Models\VerifikasiBappeda;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SlaService
{
    /**
     * Mapping tahap ke field konfigurasi siklus.
     */
    private const SLA_MAP = [
        'VERIFIKASI_KELURAHAN'  => 'sla_verifikasi_kelurahan',
        'TERUS_KECAMATAN'       => 'sla_terus_kecamatan',
        'TERUS_SKPD'            => 'sla_terus_skpd',
        'TANGGAPAN_SKPD'        => 'sla_tanggapan_skpd',
        'VERIFIKASI_BAPPEDA'    => 'sla_verifikasi_bappeda',
        'KEPUTUSAN_BAPPEDA'     => 'sla_keputusan_bappeda',
        'PERPANJANGAN'          => 'durasi_perpanjangan',
        'PERBAIKAN_BUKTI'       => 'durasi_perbaikan_bukti',
    ];

    /**
     * Hitung deadline dari sekarang (atau dari tanggal tertentu).
     */
    public function hitungDeadline(
        string $tahap,
        ?KonfigurasiSiklus $konfigurasi = null,
        ?Carbon $dari = null
    ): Carbon {
        $konfigurasi ??= KonfigurasiSiklus::aktif();

        if (! $konfigurasi) {
            throw new \RuntimeException('Tidak ada konfigurasi siklus AKTIF untuk tenant ini.');
        }

        if (! isset(self::SLA_MAP[$tahap])) {
            throw new \InvalidArgumentException("Tahap SLA tidak dikenal: {$tahap}");
        }

        $field = self::SLA_MAP[$tahap];
        $hari = (int) $konfigurasi->{$field};

        return ($dari ?? now())->copy()->addDays($hari);
    }

    /**
     * Set deadline usulan berdasarkan status barunya.
     * Hanya status yang punya SLA yang di-set; status lain akan null-kan deadline.
     */
    public function setDeadlineUsulan(Usulan $usulan, ?StatusUsulan $statusBaru = null): void
    {
        $statusBaru ??= $usulan->status;

        $tahap = match ($statusBaru) {
            StatusUsulan::USULAN_BARU            => 'VERIFIKASI_KELURAHAN',
            StatusUsulan::DIVERIFIKASI           => 'VERIFIKASI_KELURAHAN',
            StatusUsulan::DITERUSKAN_KE_KECAMATAN => 'TERUS_KECAMATAN',
            StatusUsulan::BUKTI_PERLU_PERBAIKAN  => 'PERBAIKAN_BUKTI',
            StatusUsulan::DITOLAK_SKPD           => 'KEPUTUSAN_BAPPEDA',
            StatusUsulan::DITINDAKLANJUTI        => 'VERIFIKASI_BAPPEDA',
            default                              => null,
        };

        if ($tahap === null) {
            $usulan->forceFill(['sla_deadline' => null])->save();
            return;
        }

        $deadline = $this->hitungDeadline($tahap, $usulan->konfigurasiSiklus);
        $usulan->forceFill(['sla_deadline' => $deadline])->save();
    }

    /**
     * Set deadline penerusan SKPD saat pertama kali diteruskan.
     */
    public function setDeadlinePenerusan(PenerusanSkpd $penerusan, bool $perpanjangan = false): void
    {
        $tahap = $perpanjangan ? 'PERPANJANGAN' : 'TANGGAPAN_SKPD';
        $usulan = $penerusan->usulan;

        $deadline = $this->hitungDeadline($tahap, $usulan?->konfigurasiSiklus);

        $penerusan->forceFill([
            'sla_deadline' => $deadline,
            'perpanjangan_disetujui' => $perpanjangan,
            'tanggal_perpanjangan' => $perpanjangan ? now() : null,
        ])->save();
    }

    /**
     * Set deadline untuk verifikasi Bappeda (bukti, penolakan, pengembalian).
     */
    public function setDeadlineVerifikasi(VerifikasiBappeda $verifikasi): void
    {
        $usulan = $verifikasi->usulan;
        $deadline = $this->hitungDeadline('VERIFIKASI_BAPPEDA', $usulan?->konfigurasiSiklus);

        $verifikasi->forceFill(['sla_deadline' => $deadline])->save();
    }

    /**
     * Hitung sisa waktu sebuah model (usulan / penerusan / verifikasi).
     * Mengembalikan array terstruktur untuk UI.
     */
    public function sisaWaktu(?Carbon $deadline): array
    {
        if (! $deadline) {
            return [
                'ada_deadline' => false,
                'lewat' => false,
                'hari' => null,
                'label' => 'Tanpa SLA',
            ];
        }

        $selisih = now()->diffInDays($deadline, false);

        if ($selisih >= 0) {
            return [
                'ada_deadline' => true,
                'lewat' => false,
                'hari' => (int) ceil($selisih),
                'label' => $selisih < 1
                    ? 'Kurang dari 1 hari'
                    : 'Sisa ' . (int) ceil($selisih) . ' hari',
            ];
        }

        return [
            'ada_deadline' => true,
            'lewat' => true,
            'hari' => (int) abs(floor($selisih)),
            'label' => 'Lewat ' . (int) abs(floor($selisih)) . ' hari',
        ];
    }

    /**
     * Cek apakah deadline sudah terlewati.
     */
    public function isLewatSla(?Carbon $deadline): bool
    {
        return $deadline !== null && $deadline->isPast();
    }

    /**
     * Pindai semua usulan & penerusan yang sudah lewat SLA.
     * Mengembalikan ringkasan tindakan yang dilakukan.
     */
    public function scanLewatSla(): array
    {
        $tindakan = [
            'usulan_lewati' => 0,
            'penerusan_lewati' => 0,
            'verifikasi_lewati' => 0,
        ];

        // 1. Usulan yang statusnya punya SLA dan sudah lewat
        $usulanLewat = Usulan::query()
            ->whereNotNull('sla_deadline')
            ->where('sla_deadline', '<', now())
            ->whereNotIn('status', [
                StatusUsulan::SELESAI->value,
                StatusUsulan::DIARSIPKAN->value,
                StatusUsulan::LEWAT_SLA->value,
                StatusUsulan::MASUK_REKAP_KOTA->value,
                StatusUsulan::DITOLAK_KELURAHAN->value,
                StatusUsulan::DITOLAK_KECAMATAN->value,
                StatusUsulan::DITOLAK_SKPD->value,
            ])
            ->get();

        foreach ($usulanLewat as $usulan) {
            $statusLama = $usulan->status;
            $usulan->forceFill(['status' => StatusUsulan::LEWAT_SLA])->save();

            \App\Models\RiwayatStatus::create([
                'id_usulan' => $usulan->id,
                'status_lama' => $statusLama->value,
                'status_baru' => StatusUsulan::LEWAT_SLA->value,
                'waktu' => now(),
                'catatan' => 'Otomatis: melewati SLA tahap ' . $statusLama->label(),
            ]);

            $tindakan['usulan_lewati']++;
        }

        // 2. Penerusan SKPD yang masih MENUNGGU dan sudah lewat
        $penerusanLewat = PenerusanSkpd::query()
            ->whereNotNull('sla_deadline')
            ->where('sla_deadline', '<', now())
            ->where('status_tanggapan', StatusTanggapan::MENUNGGU)
            ->get();

        foreach ($penerusanLewat as $penerusan) {
            $penerusan->forceFill([
                'status_tanggapan' => StatusTanggapan::LEWAT_SLA,
            ])->save();

            $tindakan['penerusan_lewat']++;
        }

        // 3. Verifikasi Bappeda yang belum diputuskan dan sudah lewat
        $verifikasiLewat = VerifikasiBappeda::query()
            ->whereNotNull('sla_deadline')
            ->where('sla_deadline', '<', now())
            ->whereNull('hasil')
            ->get();

        foreach ($verifikasiLewat as $verifikasi) {
            // Tandai sebagai sinyal ke Bappeda (tidak ada status final,
            // tapi bisa ditampilkan di dashboard sebagai "perlu tindakan segera")
            $tindakan['verifikasi_lewati'] = ($tindakan['verifikasi_lewati'] ?? 0) + 1;
        }

        return $tindakan;
    }

    /**
     * Ambil daftar usulan yang mendekati SLA (dalam X hari).
     */
    public function usulanMendekatiSla(int $dalamHari = 3): Collection
    {
        return Usulan::query()
            ->whereNotNull('sla_deadline')
            ->where('sla_deadline', '>', now())
            ->where('sla_deadline', '<=', now()->addDays($dalamHari))
            ->whereNotIn('status', [
                StatusUsulan::SELESAI->value,
                StatusUsulan::DIARSIPKAN->value,
            ])
            ->orderBy('sla_deadline')
            ->get();
    }
}