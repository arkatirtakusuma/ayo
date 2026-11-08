<?php

namespace App\Services;

use App\Enums\JenisNotifikasi;
use App\Enums\StatusUsulan;
use App\Models\Notifikasi;
use App\Models\PenerusanSkpd;
use App\Models\Usulan;
use App\Models\User;
use App\Notifications\UsulanEmail;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification as NotificationFacade;

class NotifikasiService
{
    /**
     * Kirim notifikasi ke satu user.
     */
    public function kirim(
        JenisNotifikasi $jenis,
        User $user,
        ?Usulan $usulan = null,
        array $data = [],
        ?array $kanalOverride = null,
        ?string $url = null, // ✅ Parameter URL ditambahkan
    ): ?Notifikasi {
        $template = $this->getTemplate($jenis);

        if (! $template) {
            throw new \InvalidArgumentException(
                "Template notifikasi untuk {$jenis->value} tidak ada di config/notifikasi.php."
            );
        }

        // ✅ PERBAIKAN ANTI-DUPLIKAT: Hanya batasi untuk pengingat (SLA) agar tidak spam.
        // Notifikasi transaksional (teruskan, tolak, kembalikan) HARUS SELALU terkirim.
        $jenisPengingat = [
            JenisNotifikasi::SLA_HAMPIR_HABIS,
            JenisNotifikasi::SLA_LEWAT,
        ];

        if ($usulan && in_array($jenis, $jenisPengingat) && $this->sudahDikirimHariIni($jenis, $usulan, $user)) {
            return null;
        }

        $judul = $this->replacePlaceholder($template['judul'], $data);
        $pesan = $this->replacePlaceholder($template['pesan'], $data);
        $kanal = $kanalOverride ?? $template['kanal'] ?? ['IN_APP'];

        $notifikasi = Notifikasi::create([
            'id_user' => $user->id,
            'id_usulan' => $usulan?->id,
            'jenis' => $jenis->value,
            'pesan' => "{$judul}\n\n{$pesan}",
            'url' => $url, // ✅ Simpan URL ke database
            'kanal' => 'IN_APP',
            'terkirim_pada' => now(),
        ]);

        // Kirim email jika diminta dan user punya email
        if (in_array('EMAIL', $kanal) && $user->email) {
            try {
                NotificationFacade::send(
                    $user,
                    new UsulanEmail($judul, $pesan, $usulan?->kode_ayo),
                );
            } catch (\Throwable $e) {
                \Log::warning('Email gagal dikirim', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $notifikasi;
    }

    /**
     * Kirim notifikasi ke semua user dengan role tertentu.
     * Opsional filter per wilayah atau SKPD.
     */
    public function kirimKeRole(
        JenisNotifikasi $jenis,
        string $role,
        ?Usulan $usulan = null,
        array $data = [],
        ?int $idWilayah = null,
        ?int $idSkpd = null,
        ?string $url = null, // ✅ Parameter URL ditambahkan
    ): int {
        $query = User::where('role', $role)->where('aktif', true);

        if ($idWilayah) {
            $query->where('id_wilayah', $idWilayah);
        }

        if ($idSkpd) {
            $query->where('id_skpd', $idSkpd);
        }

        $users = $query->get();

        $jumlah = 0;
        foreach ($users as $user) {
            if ($this->kirim($jenis, $user, $usulan, $data, url: $url)) {
                $jumlah++;
            }
        }

        return $jumlah;
    }

    /**
     * Kirim notifikasi ke pemegang SLA usulan (berdasarkan status).
     */
    public function kirimKePemegangSla(
        JenisNotifikasi $jenis,
        Usulan $usulan,
        array $data = [],
    ): int {
        $penerima = $this->getPemegangSla($usulan);

        if ($penerima->isEmpty()) {
            return 0;
        }

        $jumlah = 0;
        foreach ($penerima as $user) {
            if ($this->kirim($jenis, $user, $usulan, $data)) {
                $jumlah++;
            }
        }

        return $jumlah;
    }

    /**
     * Tentukan user yang memegang SLA saat ini berdasarkan status usulan.
     */
    public function getPemegangSla(Usulan $usulan): Collection
    {
        return match ($usulan->status) {
            StatusUsulan::USULAN_BARU,
            StatusUsulan::DIVERIFIKASI => User::where('role', 'OP_KELURAHAN')
                ->where('id_wilayah', $usulan->id_wilayah)
                ->where('aktif', true)
                ->get(),

            StatusUsulan::DITERUSKAN_KE_KECAMATAN => User::where('role', 'OP_KECAMATAN')
                ->where('aktif', true)
                ->get(),

            StatusUsulan::DITERUSKAN_KE_SKPD => $this->getOperatorSkpdDariPenerusanAktif($usulan),

            StatusUsulan::DITINDAKLANJUTI,
            StatusUsulan::DITOLAK_SKPD,
            StatusUsulan::DITANGGAPI_BELUM_TINDAK => User::where('role', 'BAPPEDA')
                ->where('aktif', true)
                ->get(),

            StatusUsulan::BUKTI_PERLU_PERBAIKAN => $this->getOperatorSkpdDariPenerusanAktif($usulan),

            default => collect(),
        };
    }

    /**
     * Kirim eskalasi SLA (H-3, H-1, H+1). Dipanggil dari scheduler.
     * Return jumlah notifikasi yang terkirim.
     */
    public function kirimEskalasiSla(int $hMinus = 3, int $hMinusKritis = 1): array
    {
        $hasil = [
            'h_minus_3' => 0,
            'h_minus_1' => 0,
            'lewat' => 0,
        ];

        // 1. H-3 (SLA tersisa <= 3 hari, belum dikirim hari ini)
        $usulanH3 = Usulan::whereNotNull('sla_deadline')
            ->whereBetween('sla_deadline', [now(), now()->addDays($hMinus)])
            ->whereNotIn('status', ['SELESAI', 'DIARSIPKAN', 'LEWAT_SLA'])
            ->get();

        foreach ($usulanH3 as $usulan) {
            $hariSisa = (int) ceil(now()->diffInDays($usulan->sla_deadline, false));
            $hasil['h_minus_3'] += $this->kirimKePemegangSla(
                JenisNotifikasi::SLA_HAMPIR_HABIS,
                $usulan,
                [
                    'kode_ayo' => $usulan->kode_ayo,
                    'hari_sisa' => $hariSisa,
                ],
            );
        }

        // 2. H-1 (SLA tersisa <= 1 hari, berbeda dari H-3)
        $usulanH1 = Usulan::whereNotNull('sla_deadline')
            ->whereBetween('sla_deadline', [now(), now()->addDay()])
            ->whereNotIn('status', ['SELESAI', 'DIARSIPKAN', 'LEWAT_SLA'])
            ->get();

        foreach ($usulanH1 as $usulan) {
            $hariSisa = (int) ceil(now()->diffInDays($usulan->sla_deadline, false));
            $hasil['h_minus_1'] += $this->kirimKePemegangSla(
                JenisNotifikasi::SLA_HAMPIR_HABIS,
                $usulan,
                [
                    'kode_ayo' => $usulan->kode_ayo,
                    'hari_sisa' => $hariSisa,
                ],
            );
        }

        // 3. Lewat SLA (kemarin atau lebih)
        $usulanLewat = Usulan::where('status', 'LEWAT_SLA')
            ->whereDate('updated_at', '>=', now()->subDays(1)->toDateString())
            ->get();

        foreach ($usulanLewat as $usulan) {
            $hasil['lewat'] += $this->kirimKePemegangSla(
                JenisNotifikasi::SLA_LEWAT,
                $usulan,
                [
                    'kode_ayo' => $usulan->kode_ayo,
                    'hari_lewat' => 1,
                ],
            );

            // Notifikasi juga ke Bappeda
            $hasil['lewat'] += $this->kirimKeRole(
                JenisNotifikasi::SLA_LEWAT,
                'BAPPEDA',
                $usulan,
                [
                    'kode_ayo' => $usulan->kode_ayo,
                    'hari_lewat' => 1,
                ],
            );
        }

        return $hasil;
    }

    // ============================================================
    // PEMBACAAN UNTUK UI
    // ============================================================

    public function getUntukUser(User $user, bool $belumDibaca = false, int $limit = 20): Collection
    {
        $query = Notifikasi::where('id_user', $user->id)
            ->orderByDesc('terkirim_pada')
            ->limit($limit);

        if ($belumDibaca) {
            $query->whereNull('dibaca_pada');
        }

        return $query->get();
    }

    public function hitungBelumDibaca(User $user): int
    {
        return Notifikasi::where('id_user', $user->id)
            ->whereNull('dibaca_pada')
            ->count();
    }

    public function tandaiDibaca(Notifikasi $notif): void
    {
        if ($notif->dibaca_pada) {
            return;
        }

        $notif->forceFill(['dibaca_pada' => now()])->save();
    }

    public function tandaiSemuaDibaca(User $user): int
    {
        return Notifikasi::where('id_user', $user->id)
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);
    }

    // ============================================================
    // HELPER PRIVAT
    // ============================================================

    private function getTemplate(JenisNotifikasi $jenis): ?array
    {
        return config("notifikasi.templates.{$jenis->value}");
    }

    private function replacePlaceholder(string $template, array $data): string
    {
        foreach ($data as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $template = str_replace(':' . $key, (string) $value, $template);
            }
        }
        return $template;
    }

    private function sudahDikirimHariIni(
        JenisNotifikasi $jenis,
        Usulan $usulan,
        User $user,
    ): bool {
        return Notifikasi::where('id_user', $user->id)
            ->where('id_usulan', $usulan->id)
            ->where('jenis', $jenis->value)
            ->whereDate('terkirim_pada', now()->toDateString())
            ->exists();
    }

    private function getOperatorSkpdDariPenerusanAktif(Usulan $usulan): Collection
    {
        $penerusan = PenerusanSkpd::where('id_usulan', $usulan->id)
            ->whereIn('status_tanggapan', ['MENUNGGU', 'LEWAT_SLA'])
            ->orderByDesc('urutan')
            ->first();

        if (! $penerusan) {
            return collect();
        }

        return User::where('role', 'OP_SKPD')
            ->where('id_skpd', $penerusan->id_skpd)
            ->where('aktif', true)
            ->get();
    }
}