<?php

namespace App\Services;

use App\Enums\AlasanMasukRekap;
use App\Enums\EntitasAudit;
use App\Enums\JenisAksi;
use App\Enums\JenisNotifikasi;
use App\Enums\Role;
use App\Enums\StatusRekapKota;
use App\Enums\StatusUsulan;
use App\Models\PenerusanSkpd;
use App\Models\RekapKota;
use App\Models\Skpd;
use App\Models\Usulan;
use App\Models\User;
use App\Models\Wilayah;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RekapService
{
    public function __construct(
        private AuditService $audit,
        private NotifikasiService $notif,
    ) {}

    // ============================================================
    // SINKRONISASI OTOMATIS
    // ============================================================

    /**
     * Scan usulan yang seharusnya masuk Rekap Kota tapi belum tercatat.
     * Idempoten: aman dijalankan berkali-kali.
     * Return ringkasan hasil.
     */
    public function sinkronisasiOtomatis(?User $bappeda = null): array
    {
        $statusWajibRekap = [
            StatusUsulan::LEWAT_SLA->value,
            StatusUsulan::DITOLAK_SKPD->value,
            StatusUsulan::DITANGGAPI_BELUM_TINDAK->value,
        ];

        // Usulan dengan status yang memicu rekap, tapi belum ada di rekap_kota
        $usulanBelumRekap = Usulan::whereIn('status', $statusWajibRekap)
            ->whereNotIn('id', function ($q) {
                $q->select('id_usulan')->from('rekap_kota');
            })
            ->get();

        $hasil = [
            'total_diproses' => 0,
            'berhasil' => 0,
            'gagal' => 0,
            'errors' => [],
        ];

        foreach ($usulanBelumRekap as $usulan) {
            $hasil['total_diproses']++;

            try {
                $alasan = $this->tentukanAlasanMasuk($usulan);
                $this->tandaiMasukRekapInternal($usulan, $alasan, $bappeda);
                $hasil['berhasil']++;
            } catch (\Throwable $e) {
                $hasil['gagal']++;
                $hasil['errors'][$usulan->id] = $e->getMessage();
            }
        }

        return $hasil;
    }

    private function tentukanAlasanMasuk(Usulan $usulan): AlasanMasukRekap
    {
        return match ($usulan->status) {
            StatusUsulan::LEWAT_SLA => AlasanMasukRekap::LEWAT_SLA,
            StatusUsulan::DITOLAK_SKPD => AlasanMasukRekap::DITOLAK_SKPD,
            StatusUsulan::DITANGGAPI_BELUM_TINDAK => AlasanMasukRekap::DITANGGAPI_BELUM_TINDAK,
            default => throw new \RuntimeException(
                "Status {$usulan->status->value} tidak memicu Rekap Kota otomatis."
            ),
        };
    }

    // ============================================================
    // PENANDAAN MASUK REKAP
    // ============================================================

    /**
     * Bappeda menandai usulan masuk Rekap Kota secara manual
     * (misal usulan strategis lintas wilayah).
     */
    public function tandaiMasukRekap(
        Usulan $usulan,
        AlasanMasukRekap $alasan,
        User $bappeda,
        ?string $catatan = null,
    ): RekapKota {
        return $this->tandaiMasukRekapInternal($usulan, $alasan, $bappeda, $catatan);
    }

    private function tandaiMasukRekapInternal(
        Usulan $usulan,
        AlasanMasukRekap $alasan,
        ?User $bappeda,
        ?string $catatan = null,
    ): RekapKota {
        // Cek duplikat
        $existing = RekapKota::where('id_usulan', $usulan->id)->first();
        if ($existing) {
            throw new \RuntimeException(
                "Usulan {$usulan->kode_ayo} sudah ada di Rekap Kota."
            );
        }

        // Ambil SKPD asal (dari penerusan terakhir)
        $skpdAsal = $usulan->penerusanSkpd()
            ->orderByDesc('urutan')
            ->first()?->id_skpd;

        return DB::transaction(function () use (
            $usulan, $alasan, $bappeda, $catatan, $skpdAsal
        ) {
            $rekap = RekapKota::create([
                'id_usulan' => $usulan->id,
                'alasan_masuk' => $alasan->value,
                'teks_usulan_snapshot' => $usulan->permasalahan,
                'kode_ayo_snapshot' => $usulan->kode_ayo,
                'id_skpd_asal_snapshot' => $skpdAsal,
                'ditandai_oleh' => $bappeda?->id,
                'ditandai_pada' => now(),
                'status' => StatusRekapKota::BARU->value,
            ]);

            $this->audit->log(
                JenisAksi::CREATE,
                EntitasAudit::REKAP_KOTA,
                $rekap->id,
                null,
                [
                    'id_usulan' => $usulan->id,
                    'alasan_masuk' => $alasan->value,
                ],
                $catatan ?? "Usulan masuk Rekap Kota: {$alasan->value}",
            );

            // Notifikasi ke Bappeda yang lain
            $this->notif->kirimKeRole(
                JenisNotifikasi::USULAN_MASUK_REKAP_KOTA, // ✅ Harus ini
                'BAPPEDA',
                $usulan,
                ['kode_ayo' => $usulan->kode_ayo],
            );

            return $rekap->fresh();
        });
    }

    // ============================================================
    // KELAYAKAN MUSRENBANG KOTA
    // ============================================================

    public function tandaiLayakMusrenbang(
        RekapKota $rekap,
        User $bappeda,
        string $alasan,
    ): RekapKota {
        if (empty($alasan)) {
            throw new \InvalidArgumentException('Alasan kelayakan wajib diisi.');
        }

        $rekap->forceFill([
            'layak_musrenbang_kota' => true,
            'alasan_kelayakan' => $alasan,
            'status' => StatusRekapKota::DIPUTUSKAN->value,
        ])->save();

        $this->audit->log(
            JenisAksi::VERIFIKASI,
            EntitasAudit::REKAP_KOTA,
            $rekap->id,
            ['layak_musrenbang_kota' => false],
            ['layak_musrenbang_kota' => true, 'alasan' => $alasan],
            'Ditandai layak Musrenbang Kota',
        );

        $usulan = $rekap->usulan;
        if ($usulan) {
            $usulan->load('wilayah.induk');
            $idKecamatan = $usulan->wilayah?->id_induk;
            $idKelurahan = $usulan->id_wilayah;
            $idWarga = $usulan->id_warga;
            $idSkpdAsal = $rekap->id_skpd_asal_snapshot;

            // 1. Notifikasi ke Warga
            if ($idWarga) {
                $warga = User::find($idWarga);
                if ($warga) {
                    $this->notif->kirim(
                        JenisNotifikasi::USULAN_LAYAK_MUSRENBANG_KOTA,
                        $warga, $usulan,
                        ['kode_ayo' => $usulan->kode_ayo],
                        url: route('cek-status.detail', $usulan->kode_ayo)
                    );
                }
            }

            // 2. Notifikasi ke Operator Kecamatan
            if ($idKecamatan) {
                $this->notif->kirimKeRole(
                    JenisNotifikasi::USULAN_LAYAK_MUSRENBANG_KOTA,
                    Role::OP_KECAMATAN->value,
                    $usulan, ['kode_ayo' => $usulan->kode_ayo],
                    idWilayah: $idKecamatan,
                    url: route('operator.kecamatan.detail', $usulan->id)
                );
            }

            // 3. Notifikasi ke Operator Kelurahan
            if ($idKelurahan) {
                $this->notif->kirimKeRole(
                    JenisNotifikasi::USULAN_LAYAK_MUSRENBANG_KOTA,
                    Role::OP_KELURAHAN->value,
                    $usulan, ['kode_ayo' => $usulan->kode_ayo],
                    idWilayah: $idKelurahan,
                    url: route('operator.kelurahan.detail', $usulan->id)
                );
            }

            // 4. ✅ Notifikasi ke Operator SKPD Asal (Sesuai Opsi C)
            if ($idSkpdAsal) {
                $this->notif->kirimKeRole(
                    JenisNotifikasi::USULAN_LAYAK_MUSRENBANG_KOTA,
                    Role::OP_SKPD->value,
                    $usulan, ['kode_ayo' => $usulan->kode_ayo],
                    idSkpd: $idSkpdAsal,
                    url: route('operator.skpd.antrean')
                );
            }
        }

        return $rekap->fresh();
    }

    public function batalkanLayak(RekapKota $rekap, User $bappeda, string $alasan): RekapKota
    {
        if (! $rekap->layak_musrenbang_kota) {
            throw new \RuntimeException('Rekap belum ditandai layak.');
        }

        $rekap->forceFill([
            'layak_musrenbang_kota' => false,
            'alasan_kelayakan' => $alasan,
        ])->save();

        $this->audit->log(
            JenisAksi::UPDATE,
            EntitasAudit::REKAP_KOTA,
            $rekap->id,
            ['layak_musrenbang_kota' => true],
            ['layak_musrenbang_kota' => false, 'alasan' => $alasan],
            'Kelayakan Musrenbang Kota dibatalkan',
        );

        return $rekap->fresh();
    }

    // ============================================================
    // PENGELOMPOKAN
    // ============================================================

    /**
     * Kelompokkan beberapa rekap kota. Item pertama jadi leader.
     */
    public function kelompokkan(
        array $rekapIds,
        string $namaKelompok,
        User $bappeda,
    ): RekapKota {
        if (count($rekapIds) < 2) {
            throw new \InvalidArgumentException('Minimal 2 rekap untuk dikelompokkan.');
        }
    
        $rekaps = RekapKota::whereIn('id', $rekapIds)->get();
    
        if ($rekaps->count() !== count($rekapIds)) {
            throw new \RuntimeException('Ada rekap yang tidak ditemukan.');
        }
    
        foreach ($rekaps as $r) {
            if ($r->dikelompokkan_dengan !== null || $r->adalah_leader_kelompok) {
                throw new \RuntimeException(
                    "Rekap ID {$r->id} sudah ada dalam kelompok lain."
                );
            }
        }
    
        // Leader = id pertama yang diberikan pemanggil (eksplisit)
        $leaderId = (int) $rekapIds[0];
        $leader = $rekaps->firstWhere('id', $leaderId);
    
        if (! $leader) {
            throw new \RuntimeException("Leader (id {$leaderId}) tidak ada dalam daftar.");
        }
    
        // Anggota = semua rekap kecuali leader (berdasarkan id, bukan urutan)
        $anggota = $rekaps->filter(fn ($r) => $r->id !== $leaderId);
    
        return DB::transaction(function () use ($leader, $anggota, $namaKelompok) {
            $leader->forceFill([
                'nama_kelompok' => $namaKelompok,
                'adalah_leader_kelompok' => true,
                'dikelompokkan_dengan' => null,
            ])->save();
    
            foreach ($anggota as $r) {
                $r->forceFill([
                    'dikelompokkan_dengan' => $leader->id,
                    'nama_kelompok' => $namaKelompok,
                    'adalah_leader_kelompok' => false,
                ])->save();
            }
    
            $this->audit->log(
                JenisAksi::UPDATE,
                EntitasAudit::REKAP_KOTA,
                $leader->id,
                null,
                [
                    'nama_kelompok' => $namaKelompok,
                    'leader_id' => $leader->id,
                    'anggota' => $anggota->pluck('id')->toArray(),
                ],
                "Kelompok baru: {$namaKelompok}",
            );
    
            return $leader->fresh();
        });
    }

    public function bubarkanKelompok(RekapKota $leader, User $bappeda): void
    {
        if (! $leader->adalah_leader_kelompok) {
            throw new \RuntimeException('Rekap ini bukan leader kelompok.');
        }

        $anggota = RekapKota::where('dikelompokkan_dengan', $leader->id)->get();

        DB::transaction(function () use ($leader, $anggota) {
            foreach ($anggota as $r) {
                $r->forceFill([
                    'dikelompokkan_dengan' => null,
                    'nama_kelompok' => null,
                ])->save();
            }

            $leader->forceFill([
                'nama_kelompok' => null,
                'adalah_leader_kelompok' => false,
            ])->save();

            $this->audit->log(
                JenisAksi::UPDATE,
                EntitasAudit::REKAP_KOTA,
                $leader->id,
                ['nama_kelompok' => $leader->nama_kelompok],
                null,
                'Kelompok dibubarkan',
            );
        });
    }

    // ============================================================
    // SNAPSHOT & STATUS
    // ============================================================

    public function perbaruiSnapshot(
        RekapKota $rekap,
        User $bappeda,
        string $alasan,
    ): RekapKota {
        $usulan = $rekap->usulan;

        $rekap->forceFill([
            'teks_usulan_snapshot' => $usulan->permasalahan,
            'kode_ayo_snapshot' => $usulan->kode_ayo,
            'snapshot_diperbarui' => true,
            'alasan_perbarui_snapshot' => $alasan,
        ])->save();

        $this->audit->log(
            JenisAksi::UPDATE,
            EntitasAudit::REKAP_KOTA,
            $rekap->id,
            ['teks_snapshot' => 'diperbarui'],
            ['teks_snapshot' => $usulan->permasalahan],
            "Snapshot diperbarui: {$alasan}",
        );

        return $rekap->fresh();
    }

    public function ubahStatus(RekapKota $rekap, StatusRekapKota $status): RekapKota
    {
        $lama = $rekap->status;
        $rekap->forceFill(['status' => $status->value])->save();

        $this->audit->log(
            JenisAksi::UPDATE,
            EntitasAudit::REKAP_KOTA,
            $rekap->id,
            ['status' => $lama->value],
            ['status' => $status->value],
            'Status rekap diubah',
        );

        return $rekap->fresh();
    }

    // ============================================================
    // DASHBOARD KEPATUHAN SKPD
    // ============================================================

    /**
     * Kepatuhan per SKPD untuk periode tertentu.
     */
    public function getKepatuhanSkpd(
        ?Carbon $dari = null,
        ?Carbon $sampai = null,
    ): Collection {
        $dari ??= now()->startOfYear();
        $sampai ??= now();

        $data = PenerusanSkpd::query()
            ->whereBetween('tanggal_terus', [$dari, $sampai])
            ->with('skpd')
            ->get()
            ->groupBy('id_skpd');

        $hasil = [];
        foreach ($data as $idSkpd => $items) {
            $skpd = $items->first()->skpd;
            if (! $skpd) continue;

            $total = $items->count();
            $ditanggapi = $items->whereNotNull('tanggal_tanggapan')->count();
            $lewat = $items->filter(fn ($p) =>
                $p->status_tanggapan === 'LEWAT_SLA'
                || ($p->tanggal_tanggapan && $p->sla_deadline && $p->tanggal_tanggapan->gt($p->sla_deadline))
            )->count();
            $patuh = $ditanggapi - $lewat;

            $rataHari = $items
                ->filter(fn ($p) => $p->tanggal_tanggapan)
                ->avg(fn ($p) => $p->tanggal_terus->diffInDays($p->tanggal_tanggapan));

            $hasil[] = (object) [
                'id_skpd' => $idSkpd,
                'nama_skpd' => $skpd->nama,
                'singkatan' => $skpd->singkatan,
                'total' => $total,
                'ditanggapi' => $ditanggapi,
                'patuh' => $patuh,
                'lewat' => $lewat,
                'belum' => $total - $ditanggapi,
                'persen_patuh' => $ditanggapi > 0 ? round(($patuh / $ditanggapi) * 100, 1) : null,
                'rata_hari' => $rataHari ? round($rataHari, 1) : null,
            ];
        }

        usort($hasil, fn ($a, $b) => ($a->persen_patuh ?? 0) <=> ($b->persen_patuh ?? 0));

        return collect($hasil);
    }

    // ============================================================
    // DASHBOARD KEPATUHAN WILAYAH
    // ============================================================

    /**
     * Kepatuhan per kecamatan. Drill-down ke kelurahan via getKepatuhanKelurahan().
     */
    public function getKepatuhanKecamatan(
        ?Carbon $dari = null,
        ?Carbon $sampai = null,
    ): Collection {
        $dari ??= now()->startOfYear();
        $sampai ??= now();

        $kecamatans = Wilayah::where('level', 'KECAMATAN')->get();

        $hasil = [];
        foreach ($kecamatans as $kec) {
            $kelurahanIds = Wilayah::where('level', 'KELURAHAN')
                ->where('id_induk', $kec->id)
                ->pluck('id');

            $stats = $this->hitungKepatuhanWilayah($kelurahanIds, $dari, $sampai);

            $hasil[] = (object) array_merge(
                [
                    'id_wilayah' => $kec->id,
                    'nama' => $kec->nama,
                    'level' => 'KECAMATAN',
                ],
                $stats,
            );
        }

        return collect($hasil);
    }

    /**
     * Kepatuhan per kelurahan dalam satu kecamatan.
     */
    public function getKepatuhanKelurahan(
        int $idKecamatan,
        ?Carbon $dari = null,
        ?Carbon $sampai = null,
    ): Collection {
        $dari ??= now()->startOfYear();
        $sampai ??= now();

        $kelurahans = Wilayah::where('level', 'KELURAHAN')
            ->where('id_induk', $idKecamatan)
            ->get();

        $hasil = [];
        foreach ($kelurahans as $kel) {
            $stats = $this->hitungKepatuhanWilayah([$kel->id], $dari, $sampai);

            $hasil[] = (object) array_merge(
                [
                    'id_wilayah' => $kel->id,
                    'nama' => $kel->nama,
                    'level' => 'KELURAHAN',
                ],
                $stats,
            );
        }

        return collect($hasil);
    }

    private function hitungKepatuhanWilayah(
        array|Collection $idWilayahs,
        Carbon $dari,
        Carbon $sampai,
    ): array {
        if ($idWilayahs instanceof Collection) {
            $idWilayahs = $idWilayahs->all();
        }

        $usulan = Usulan::whereIn('id_wilayah', $idWilayahs)
            ->whereBetween('created_at', [$dari, $sampai])
            ->get();

        $total = $usulan->count();

        if ($total === 0) {
            return [
                'total' => 0, 'diverifikasi' => 0, 'patuh' => 0,
                'lewat' => 0, 'belum' => 0,
                'persen_patuh' => null, 'rata_hari' => null,
            ];
        }

        // Batch: ambil semua riwayat DIVERIFIKASI untuk usulan ini sekaligus
        $usulanIds = $usulan->pluck('id')->toArray();
        $riwayatDiverifikasi = \App\Models\RiwayatStatus::whereIn('id_usulan', $usulanIds)
            ->where('status_baru', 'DIVERIFIKASI')
            ->orderBy('waktu')
            ->get()
            ->groupBy('id_usulan')
            ->map(fn ($items) => $items->first());

        // Status yang menandakan usulan sudah melewati tahap verifikasi awal
        $statusMelewatiVerifikasi = [
            'DIVERIFIKASI', 'KEWENANGAN_KELURAHAN', 'DITERUSKAN_KE_KECAMATAN',
            'KEWENANGAN_KECAMATAN', 'DITERUSKAN_KE_SKPD', 'PERPANJANGAN_SLA',
            'DITINDAKLANJUTI', 'BUKTI_PERLU_PERBAIKAN',
            'DITOLAK_KELURAHAN', 'DITOLAK_KECAMATAN', 'DITOLAK_SKPD',
            'DIKEMBALIKAN_KE_KECAMATAN', 'DITANGGAPI_BELUM_TINDAK',
            'LEWAT_SLA', 'MASUK_REKAP_KOTA', 'SELESAI', 'DIARSIPKAN',
        ];

        // Hitung patuh dari riwayat DIVERIFIKASI
        $patuh = 0;
        $durasiList = [];

        foreach ($riwayatDiverifikasi as $idUsulan => $riwayat) {
            $u = $usulan->firstWhere('id', $idUsulan);
            if (! $u) continue;

            $durasi = (int) $riwayat->waktu->diffInDays($u->created_at);
            $durasiList[] = $durasi;

            if ($durasi <= 7) {
                $patuh++;
            }
        }

        // Diverifikasi = punya riwayat DIVERIFIKASI ATAU status sudah melewati verifikasi
        $diverifikasi = $usulan->filter(function ($u) use ($riwayatDiverifikasi, $statusMelewatiVerifikasi) {
            return isset($riwayatDiverifikasi[$u->id])
                || in_array($u->status->value, $statusMelewatiVerifikasi, true);
        })->count();

        $lewat = max(0, $diverifikasi - $patuh);
        $belum = max(0, $total - $diverifikasi);
        $rataHari = count($durasiList) > 0
            ? round(array_sum($durasiList) / count($durasiList), 1)
            : null;
        $persenPatuh = $diverifikasi > 0
            ? round(($patuh / $diverifikasi) * 100, 1)
            : null;

        return [
            'total' => $total,
            'diverifikasi' => $diverifikasi,
            'patuh' => $patuh,
            'lewat' => $lewat,
            'belum' => $belum,
            'persen_patuh' => $persenPatuh,
            'rata_hari' => $rataHari,
        ];
    }
    
    // ============================================================
    // RINGKASAN & DAFTAR REKAP KOTA
    // ============================================================

    public function getRingkasanRekapKota(?int $tahun = null): array
    {
        $tahun ??= (int) now()->format('Y');

        $base = RekapKota::whereHas('usulan', fn ($q) =>
            $q->where('tahun_siklus', $tahun)
        );

        return [
            'total_masuk_rekap' => (clone $base)->count(),
            'layak_musrenbang' => (clone $base)->where('layak_musrenbang_kota', true)->count(),
            'belum_diputuskan' => (clone $base)->where('status', StatusRekapKota::BARU->value)->count(),
            'diputuskan' => (clone $base)->where('status', StatusRekapKota::DIPUTUSKAN->value)->count(),
            'selesai' => (clone $base)->where('status', StatusRekapKota::SELESAI->value)->count(),
            'per_alasan' => (clone $base)
                ->select('alasan_masuk', DB::raw('count(*) as jumlah'))
                ->groupBy('alasan_masuk')
                ->pluck('jumlah', 'alasan_masuk')
                ->toArray(),
            'jumlah_kelompok' => (clone $base)
                ->where('adalah_leader_kelompok', true)
                ->count(),
        ];
    }

    public function getDaftarRekapKota(array $filter = [])
    {
        $query = RekapKota::query()
            ->with(['usulan.wilayah', 'skpdAsal', 'penanda'])
            ->orderByDesc('ditandai_pada');

        if (! empty($filter['tahun'])) {
            $query->whereHas('usulan', fn ($q) =>
                $q->where('tahun_siklus', $filter['tahun'])
            );
        }

        if (! empty($filter['alasan'])) {
            $query->where('alasan_masuk', $filter['alasan']);
        }

        if (isset($filter['layak'])) {
            $query->where('layak_musrenbang_kota', (bool) $filter['layak']);
        }

        if (! empty($filter['status'])) {
            $query->where('status', $filter['status']);
        }

        if (! empty($filter['id_wilayah'])) {
            $query->whereHas('usulan', fn ($q) =>
                $q->where('id_wilayah', $filter['id_wilayah'])
            );
        }

        return $query->paginate(20);
    }

    // ============================================================
    // BAHAN MUSRENBANG KOTA
    // ============================================================

    /**
     * Ambil semua rekap yang layak Musrenbang Kota, terurut.
     * Return terstruktur untuk ekspor ke PDF/Excel.
     */
    public function getBahanMusrenbangKota(?int $tahun = null): Collection
    {
        $tahun ??= (int) now()->format('Y');

        return RekapKota::where('layak_musrenbang_kota', true)
            ->whereHas('usulan', fn ($q) =>
                $q->where('tahun_siklus', $tahun)
            )
            ->with(['usulan.wilayah.induk', 'usulan.itemKamus', 'skpdAsal'])
            ->orderBy('nama_kelompok')
            ->orderByDesc('ditandai_pada')
            ->get()
            ->map(fn ($r) => (object) [
                'nama_kelompok' => $r->nama_kelompok ?? '(Tanpa kelompok)',
                'kode_ayo' => $r->kode_ayo_snapshot,
                'teks_usulan' => $r->teks_usulan_snapshot,
                'alasan_masuk' => $r->alasan_masuk->value,
                'alasan_kelayakan' => $r->alasan_kelayakan,
                'skpd_asal' => $r->skpdAsal?->nama,
                'wilayah' => $r->usulan?->wilayah?->nama,
                'kecamatan' => $r->usulan?->wilayah?->induk?->nama,
                'item_kamus' => $r->usulan?->itemKamus?->nama_item,
            ]);
    }

    public function simpanHasilMusrenbang(
        RekapKota $rekap,
        \App\Enums\HasilMusrenbangKota $hasil,
        string $catatan,
        User $bappeda
    ): RekapKota {
        $rekap->forceFill([
            'hasil_musrenbang_kota' => $hasil->value,
            'catatan_musrenbang_kota' => $catatan,
            'diputuskan_musrenbang_pada' => now(),
            'status' => StatusRekapKota::SELESAI->value, // Status berubah jadi SELESAI (Masuk Arsip)
        ])->save();

        $this->audit->log(
            JenisAksi::UPDATE, EntitasAudit::REKAP_KOTA, $rekap->id,
            null,
            ['hasil' => $hasil->value, 'catatan' => $catatan],
            "Keputusan Musrenbang Kota: {$hasil->label()}"
        );

        // Notifikasi Hasil ke Warga, Kelurahan, Kecamatan, SKPD
        $usulan = $rekap->usulan;
        if ($usulan) {
            $usulan->load('wilayah.induk');
            $data = [
                'kode_ayo' => $usulan->kode_ayo,
                'hasil' => $hasil->label(),
                'catatan' => $catatan ?: '-'
            ];

            // Notif Warga
            if ($usulan->id_warga) {
                $warga = User::find($usulan->id_warga);
                if ($warga) {
                    $this->notif->kirim(JenisNotifikasi::USULAN_HASIL_MUSRENBANG_KOTA, $warga, $usulan, $data, url: route('cek-status.detail', $usulan->kode_ayo));
                }
            }
            
            // Notif Kelurahan & Kecamatan
            if ($usulan->wilayah?->id_induk) {
                $this->notif->kirimKeRole(JenisNotifikasi::USULAN_HASIL_MUSRENBANG_KOTA, Role::OP_KECAMATAN->value, $usulan, $data, idWilayah: $usulan->wilayah->id_induk, url: route('operator.kecamatan.detail', $usulan->id));
            }
            if ($usulan->id_wilayah) {
                $this->notif->kirimKeRole(JenisNotifikasi::USULAN_HASIL_MUSRENBANG_KOTA, Role::OP_KELURAHAN->value, $usulan, $data, idWilayah: $usulan->id_wilayah, url: route('operator.kelurahan.detail', $usulan->id));
            }
            
            // Notif SKPD Asal
            if ($rekap->id_skpd_asal_snapshot) {
                $this->notif->kirimKeRole(JenisNotifikasi::USULAN_HASIL_MUSRENBANG_KOTA, Role::OP_SKPD->value, $usulan, $data, idSkpd: $rekap->id_skpd_asal_snapshot, url: route('operator.skpd.antrean'));
            }
        }

        return $rekap->fresh();
    }

    /*
    public function tandaiTidakLayak(
        RekapKota $rekap,
        string $alasan,
        User $bappeda
    ): RekapKota {
        $rekap->forceFill([
            'layak_musrenbang_kota' => false,
            'hasil_musrenbang_kota' => \App\Enums\HasilMusrenbangKota::TIDAK_LAYAK->value,
            'catatan_musrenbang_kota' => $alasan,
            'diputuskan_musrenbang_pada' => now(),
            'status' => StatusRekapKota::SELESAI->value, // Langsung pindah ke Arsip
        ])->save();

        $this->audit->log(
            JenisAksi::UPDATE, EntitasAudit::REKAP_KOTA, $rekap->id,
            null,
            ['hasil' => 'TIDAK_LAYAK', 'catatan' => $alasan],
            "Usulan ditandai Tidak Layak: {$alasan}"
        );

        // Notifikasi ke Warga, Kelurahan, Kecamatan, SKPD
        $usulan = $rekap->usulan;
        if ($usulan) {
            $usulan->load('wilayah.induk');
            $data = [
                'kode_ayo' => $usulan->kode_ayo,
                'hasil' => 'Tidak Layak / Ditolak Bappeda',
                'catatan' => $alasan
            ];

            if ($usulan->id_warga) {
                $warga = User::find($usulan->id_warga);
                if ($warga) {
                    $this->notif->kirim(JenisNotifikasi::USULAN_HASIL_MUSRENBANG_KOTA, $warga, $usulan, $data, url: route('cek-status.detail', $usulan->kode_ayo));
                }
            }
            if ($usulan->wilayah?->id_induk) {
                $this->notif->kirimKeRole(JenisNotifikasi::USULAN_HASIL_MUSRENBANG_KOTA, Role::OP_KECAMATAN->value, $usulan, $data, idWilayah: $usulan->wilayah->id_induk, url: route('operator.kecamatan.detail', $usulan->id));
            }
            if ($usulan->id_wilayah) {
                $this->notif->kirimKeRole(JenisNotifikasi::USULAN_HASIL_MUSRENBANG_KOTA, Role::OP_KELURAHAN->value, $usulan, $data, idWilayah: $usulan->id_wilayah, url: route('operator.kelurahan.detail', $usulan->id));
            }
            if ($rekap->id_skpd_asal_snapshot) {
                $this->notif->kirimKeRole(JenisNotifikasi::USULAN_HASIL_MUSRENBANG_KOTA, Role::OP_SKPD->value, $usulan, $data, idSkpd: $rekap->id_skpd_asal_snapshot, url: route('operator.skpd.antrean'));
            }
        }

        return $rekap->fresh();
    }
    */

    public function tandaiTidakLayak(RekapKota $rekap, string $alasan, User $bappeda): RekapKota
    {
        $rekap->forceFill([
            'layak_musrenbang_kota' => false,
            'hasil_musrenbang_kota' => \App\Enums\HasilMusrenbangKota::TIDAK_LAYAK->value,
            'catatan_musrenbang_kota' => $alasan,
            'diputuskan_musrenbang_pada' => now(),
            'status' => StatusRekapKota::DITOLAK->value, // ✅ Ubah ke DITOLAK
        ])->save();

        $this->audit->log(JenisAksi::UPDATE, EntitasAudit::REKAP_KOTA, $rekap->id, null, ['hasil' => 'TIDAK_LAYAK'], "Usulan ditandai Tidak Layak: {$alasan}");

        // Notifikasi ke Warga, Kel, Kec, SKPD
        $usulan = $rekap->usulan;
        if ($usulan) {
            $usulan->load('wilayah.induk');
            $data = ['kode_ayo' => $usulan->kode_ayo, 'alasan' => strip_tags($alasan)];
            
            if ($usulan->id_warga) {
                $warga = User::find($usulan->id_warga);
                if ($warga) $this->notif->kirim(JenisNotifikasi::USULAN_DITOLAK_BAPPEDA, $warga, $usulan, $data, url: route('cek-status.detail', $usulan->kode_ayo));
            }
            if ($usulan->wilayah?->id_induk) {
                $this->notif->kirimKeRole(JenisNotifikasi::USULAN_DITOLAK_BAPPEDA, Role::OP_KECAMATAN->value, $usulan, $data, idWilayah: $usulan->wilayah->id_induk, url: route('operator.kecamatan.detail', $usulan->id));
            }
            if ($usulan->id_wilayah) {
                $this->notif->kirimKeRole(JenisNotifikasi::USULAN_DITOLAK_BAPPEDA, Role::OP_KELURAHAN->value, $usulan, $data, idWilayah: $usulan->id_wilayah, url: route('operator.kelurahan.detail', $usulan->id));
            }
        }

        return $rekap->fresh();
    }

    public function arsipkanDitolak(RekapKota $rekap, User $bappeda): RekapKota
    {
        $rekap->forceFill([
            'status' => StatusRekapKota::DIARSIPKAN->value, // ✅ Pindah ke Arsip
        ])->save();

        $this->audit->log(JenisAksi::UPDATE, EntitasAudit::REKAP_KOTA, $rekap->id, ['status' => StatusRekapKota::DITOLAK->value], ['status' => StatusRekapKota::DIARSIPKAN->value], "Usulan Ditolak diarsipkan.");

        return $rekap->fresh();
    }

    public function batalkanPenolakan(RekapKota $rekap, User $bappeda): RekapKota
    {
        $rekap->forceFill([
            'layak_musrenbang_kota' => false,
            'hasil_musrenbang_kota' => null,
            'catatan_musrenbang_kota' => null,
            'diputuskan_musrenbang_pada' => null,
            'status' => StatusRekapKota::BARU->value, // ✅ Kembali ke antrean awal
        ])->save();

        $this->audit->log(JenisAksi::UPDATE, EntitasAudit::REKAP_KOTA, $rekap->id, ['status' => StatusRekapKota::DITOLAK->value], ['status' => StatusRekapKota::BARU->value], "Penolakan dibatalkan, usulan kembali ke antrean.");

        return $rekap->fresh();
    }

    public function kembalikanKeWilayah(RekapKota $rekap, User $bappeda, string $target, string $alasan): void
    {
        $usulan = $rekap->usulan;
        if (!$usulan) throw new \RuntimeException('Usulan tidak ditemukan.');

        $statusLama = $usulan->status->value;
        $statusBaru = $target === 'KELURAHAN' 
            ? StatusUsulan::DIKEMBALIKAN_KE_KELURAHAN->value 
            : StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value;

        DB::transaction(function () use ($rekap, $usulan, $bappeda, $target, $alasan, $statusLama, $statusBaru) {
            // 1. Hapus dari Rekap Kota
            $rekap->delete();

            // 2. Ubah status usulan
            $usulan->forceFill([
                'status' => $statusBaru,
                'sla_deadline' => null, // Hapus SLA Rekap Kota
            ])->save();

            // 3. Catat Riwayat
            \App\Models\RiwayatStatus::create([
                'id_usulan' => $usulan->id,
                'status_lama' => $statusLama,
                'status_baru' => $statusBaru,
                'aktor' => $bappeda->id,
                'waktu' => now(),
                'catatan' => "Dikembalikan oleh Bappeda ke {$target}: {$alasan}",
            ]);

            // 4. Audit Log
            $this->audit->log(
                JenisAksi::KEMBALIKAN,
                EntitasAudit::REKAP_KOTA,
                $rekap->id,
                ['status' => 'MASUK_REKAP_KOTA'],
                ['status' => $statusBaru, 'target' => $target],
                "Usulan dikembalikan ke {$target}. Alasan: {$alasan}"
            );

            // 5. Kirim Notifikasi
            $data = ['kode_ayo' => $usulan->kode_ayo, 'alasan' => $alasan];
            
            if ($target === 'KELURAHAN') {
                $this->notif->kirimKeRole(
                    JenisNotifikasi::USULAN_DIKEMBALIKAN_KE_KELURAHAN,
                    Role::OP_KELURAHAN->value,
                    $usulan, $data, idWilayah: $usulan->id_wilayah, 
                    url: route('operator.kelurahan.detail', $usulan->id)
                );
            } else {
                $this->notif->kirimKeRole(
                    JenisNotifikasi::USULAN_DIKEMBALIKAN,
                    Role::OP_KECAMATAN->value,
                    $usulan, $data, idWilayah: $usulan->wilayah?->id_induk, 
                    url: route('operator.kecamatan.detail', $usulan->id)
                );
            }
        });
    }
}