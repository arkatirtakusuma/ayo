<?php

namespace App\Services;

use App\Enums\EntitasAudit;
use App\Enums\Kewenangan;
use App\Enums\StatusUsulan;
use App\Enums\JenisNotifikasi;
use App\Enums\Role;
use App\Models\RiwayatStatus;
use App\Models\UsulanKeputusanKewenangan;
use App\Models\ItemKamusUsulan;
use App\Models\ItemKriteriaKewenangan;
use App\Models\Skpd;
use App\Models\Usulan;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class KewenanganService
{
    public function __construct(
        private AuditService $audit,
        private PenerusanService $penerusan,
        private SlaService $sla,
        private NotifikasiService $notifikasi,
        private RekapService $rekapSvc, // ✅ Tambahkan RekapService
    ) {}

    // ============================================================
    // ANALISIS
    // ============================================================

    public function analisis(ItemKamusUsulan $item): array
    {
        $kriteria = $item->kriteria()->where('aktif', true)->orderBy('prioritas')->get();
        $rekomendasi = $kriteria->firstWhere('is_default', true) ?? $kriteria->first();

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

    public function analisisUsulan(Usulan $usulan): array
    {
        if (! $usulan->itemKamus) {
            return [
                'item' => null,
                'kriteria' => [],
                'rekomendasi' => null,
                'ada_kriteria' => false,
                'catatan' => 'Usulan belum memiliki item kamus.',
            ];
        }
        return $this->analisis($usulan->itemKamus);
    }

    // ============================================================
    // KEPUTUSAN
    // ============================================================

    public function putuskanBerdasarkanKriteria(
        Usulan $usulan,
        ItemKriteriaKewenangan $kriteria,
        User $operator,
        ?string $catatan = null,
        ?string $dariLevel = null,
    ): UsulanKeputusanKewenangan {
        $this->validasiKriteriaMilikUsulan($usulan, $kriteria);
    
        if ($kriteria->kewenangan_hasil === Kewenangan::SKPD && ! $kriteria->id_skpd_pelaksana) {
            throw new \RuntimeException('Kriteria ini menghasilkan kewenangan SKPD, tetapi SKPD pelaksana belum diatur.');
        }
    
        return $this->simpanKeputusan(
            $usulan, $kriteria->kewenangan_hasil, $kriteria->id_skpd_pelaksana,
            $kriteria->id, $operator, $catatan, $dariLevel,
        );
    }

    public function putuskanManual(
        Usulan $usulan,
        Kewenangan $kewenangan,
        User $operator,
        ?Skpd $skpd = null,
        ?string $alasan = null,
        ?string $dariLevel = null,
    ): UsulanKeputusanKewenangan {
        if (empty($alasan)) {
            throw new \InvalidArgumentException('Override manual wajib menyertakan alasan.');
        }
    
        if ($kewenangan === Kewenangan::SKPD && ! $skpd) {
            throw new \InvalidArgumentException('Kewenangan SKPD wajib menentukan SKPD tujuan.');
        }
    
        return $this->simpanKeputusan(
            $usulan, $kewenangan, $skpd?->id, null, $operator, $alasan, $dariLevel,
        );
    }

    public function tarikDariKelurahan(
        Usulan $usulan,
        User $operatorKecamatan,
        string $alasan,
    ): UsulanKeputusanKewenangan {
        if ($usulan->status !== StatusUsulan::KEWENANGAN_KELURAHAN) {
            throw new \RuntimeException(
                "Usulan tidak dalam status KEWENANGAN_" . strtoupper(label_kelurahan()) .". Saat ini: {$usulan->status->value}."
            );
        }

        if (empty(trim($alasan))) {
            throw new \InvalidArgumentException('Alasan penarikan wajib diisi.');
        }

        $statusLama = $usulan->status;

        return DB::transaction(function () use ($usulan, $operatorKecamatan, $alasan, $statusLama) {
            $keputusan = UsulanKeputusanKewenangan::create([
                'id_usulan' => $usulan->id,
                'id_item_kamus' => $usulan->id_item_kamus,
                'id_kriteria' => null,
                'kewenangan' => Kewenangan::KECAMATAN->value,
                'id_skpd_tujuan' => null,
                'diputuskan_oleh' => $operatorKecamatan->id,
                'diputuskan_pada' => now(),
                'catatan' => "Ditarik dari kelurahan: {$alasan}",
            ]);

            $usulan->forceFill([
                'status' => StatusUsulan::DITERUSKAN_KE_KECAMATAN,
                'sla_deadline' => $this->sla->hitungDeadline('TERUS_KECAMATAN', $usulan->konfigurasiSiklus),
            ])->save();

            \App\Models\RiwayatStatus::create([
                'id_usulan' => $usulan->id,
                'status_lama' => $statusLama->value,
                'status_baru' => StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
                'aktor' => $operatorKecamatan->id,
                'waktu' => now(),
                'catatan' => "Ditarik dari kelurahan: {$alasan}",
            ]);

            $this->audit->log(
                \App\Enums\JenisAksi::UPDATE, EntitasAudit::USULAN, $usulan->id,
                ['status' => $statusLama->value],
                ['status' => StatusUsulan::DITERUSKAN_KE_KECAMATAN->value, 'ditarik_oleh' => $operatorKecamatan->id, 'alasan' => $alasan],
                "Ditarik dari kelurahan: {$alasan}",
            );

            return $keputusan;
        });
    }

    private function simpanKeputusan(
        Usulan $usulan,
        Kewenangan $kewenangan,
        ?int $idSkpdTujuan,
        ?int $idKriteria,
        User $operator,
        ?string $catatan,
        ?string $dariLevel = null,
    ): UsulanKeputusanKewenangan {
        
        return DB::transaction(function () use ($usulan, $kewenangan, $idSkpdTujuan, $idKriteria, $operator, $catatan, $dariLevel) {
            $statusLama = $usulan->status;

            $statusBaru = match ($kewenangan) {
                Kewenangan::KELURAHAN => StatusUsulan::KEWENANGAN_KELURAHAN,
                Kewenangan::KECAMATAN => $dariLevel === 'KELURAHAN'
                    ? StatusUsulan::DITERUSKAN_KE_KECAMATAN
                    : StatusUsulan::KEWENANGAN_KECAMATAN,
                Kewenangan::SKPD => StatusUsulan::DITERUSKAN_KE_SKPD,
                Kewenangan::KOTA => StatusUsulan::MASUK_REKAP_KOTA,
            };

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

            // ✅ VALIDASI KETAT: Jika SKPD, pastikan SKPD tujuan ada SEBELUM ubah status
            if ($kewenangan === Kewenangan::SKPD && ! $idSkpdTujuan) {
                throw new \InvalidArgumentException('Gagal: Kewenangan SKPD dipilih, tetapi SKPD tujuan tidak ditemukan. Silakan pilih SKPD kembali.');
            }

            $usulan->forceFill(['status' => $statusBaru])->save();

            \App\Models\RiwayatStatus::create([
                'id_usulan' => $usulan->id,
                'status_lama' => $statusLama->value,
                'status_baru' => $statusBaru->value,
                'aktor' => $operator->id,
                'waktu' => now(),
                'catatan' => $catatan,
            ]);

            $this->audit->log(
                \App\Enums\JenisAksi::UPDATE, EntitasAudit::USULAN, $usulan->id,
                ['status' => $statusLama->value],
                ['status' => $statusBaru->value, 'kewenangan' => $kewenangan->value, 'skpd_tujuan' => $idSkpdTujuan, 'kriteria_id' => $idKriteria],
                $catatan ?? "Keputusan kewenangan: {$kewenangan->value}",
            );

            // ✅ JIKA DITERUSKAN DARI KELURAHAN KE KECAMATAN
            if ($statusBaru === StatusUsulan::DITERUSKAN_KE_KECAMATAN && $dariLevel === 'KELURAHAN') {
                try {
                    $usulan->load('wilayah.induk');
                    $kecamatanId = $usulan->wilayah?->induk?->id;
                    
                    if ($kecamatanId) {
                        $this->notifikasi->kirimKeRole(
                            JenisNotifikasi::USULAN_DITERUSKAN_KE_KECAMATAN,
                            Role::OP_KECAMATAN->value,
                            $usulan->fresh(),
                            ['kode_ayo' => $usulan->kode_ayo],
                            idWilayah: $kecamatanId,
                            url: route('operator.kecamatan.detail', $usulan->id)
                        );
                    }
                } catch (\Throwable $e) { \Log::warning('Gagal notif kecamatan: ' . $e->getMessage()); }
            }

            // JIKA KEWENANGAN ADALAH KOTA (BAPPEDA)
            if ($kewenangan === Kewenangan::KOTA) {
                // ✅ TANPA TRY-CATCH: Biarkan error terlihat jika ada
                $this->rekapSvc->tandaiMasukRekap(
                    $usulan->fresh(),
                    \App\Enums\AlasanMasukRekap::KEWENANGAN_KOTA,
                    $operator,
                    $catatan ?? 'Diteruskan dari ' . label_wilayah() . '/' . label_kelurahan()
                );

                $this->notifikasi->kirimKeRole(
                    JenisNotifikasi::USULAN_MASUK_REKAP_KOTA,
                    Role::BAPPEDA->value,
                    $usulan->fresh(),
                    ['kode_ayo' => $usulan->kode_ayo],
                    url: route('operator.bappeda.rekap-kota')
                );
            }

            // ✅ JIKA KEWENANGAN ADALAH SKPD
            if ($kewenangan === Kewenangan::SKPD && $idSkpdTujuan) {
                $skpd = Skpd::find($idSkpdTujuan);
                if ($skpd) {
                    $this->penerusan->teruskan(
                        $usulan->fresh(), $skpd, $operator,
                        $catatan ?? 'Diteruskan otomatis setelah keputusan kewenangan',
                    );
                }
            }

            return $keputusan;
        });
    }

    // ============================================================
    // PEMBACAAN & VALIDASI
    // ============================================================

    public function getKeputusanTerkini(Usulan $usulan): ?UsulanKeputusanKewenangan
    {
        return $usulan->keputusanKewenangan()->orderByDesc('diputuskan_pada')->first();
    }

    public function getRiwayat(Usulan $usulan): Collection
    {
        return $usulan->keputusanKewenangan()->orderByDesc('diputuskan_pada')->get();
    }

    public function cekPerwal(ItemKamusUsulan $item): array
    {
        $perwalAktif = \App\Models\PerwalKewenangan::query()->where('aktif', true)->orderByDesc('berlaku_mulai')->first();
        $regulasiItem = $item->regulasi()->orderByDesc('tahun')->get();

        return [
            'perwal_aktif' => $perwalAktif ? [
                'versi' => $perwalAktif->versi,
                'nomor' => $perwalAktif->nomor,
                'tahun' => $perwalAktif->tahun,
                'tentang' => $perwalAktif->tentang,
                'berlaku_mulai' => $perwalAktif->berlaku_mulai,
            ] : null,
            'regulasi_item' => $regulasiItem->map(fn ($r) => [
                'jenis' => $r->jenis, 'nomor' => $r->nomor, 'tahun' => $r->tahun,
                'tentang' => $r->tentang, 'keterangan' => $r->keterangan,
            ])->toArray(),
        ];
    }

    private function validasiKriteriaMilikUsulan(Usulan $usulan, ItemKriteriaKewenangan $kriteria): void
    {
        if (! $usulan->id_item_kamus) throw new \RuntimeException('Usulan belum memiliki item kamus.');
        if ($kriteria->id_item !== $usulan->id_item_kamus) throw new \InvalidArgumentException('Kriteria yang dipilih bukan milik item kamus pada usulan ini.');
        if (! $kriteria->aktif) throw new \InvalidArgumentException('Kriteria sudah tidak aktif.');
    }
}