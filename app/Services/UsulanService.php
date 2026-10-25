<?php

namespace App\Services;

use App\Enums\EntitasAudit;
use App\Enums\JenisAksi;
use App\Enums\LokasiSumber;
use App\Enums\StatusUsulan;
use App\Enums\SumberUsulan;
use App\Enums\VerifikasiStatus;
use App\Models\ItemKamusUsulan;
use App\Models\KonfigurasiSiklus;
use App\Models\User;
use App\Models\Usulan;
use App\Models\Wilayah;
use Illuminate\Support\Facades\DB;

class UsulanService
{
    public function __construct(
        private KodeAyoService $kodeAyo,
        private KodeUnikWargaService $kodeUnik,
        private GeotagService $geotag,
        private AuditService $audit,
    ) {}

    /**
     * Buat usulan baru dari input warga.
     *
     * @param array $data {
     *   permasalahan: string,
     *   manfaat?: string,
     *   uraian_kelompok_sasaran?: string,
     *   sasaran_miskin: bool, sasaran_difabel: bool, ...
     *   lokasi_pekerjaan_teks: string,
     *   lokasi_pelapor_lat?: float, lokasi_pelapor_lng?: float,
     *   lokasi_pelapor_akurasi?: float,
     *   id_kategori_item: int,
     *   id_item_kamus?: int (nullable jika "tidak ada yang cocok"),
     *   contact_person?: string, contact_hp?: string,
     * }
     */
    public function buatDariWarga(array $data, User $warga): Usulan
    {
        // 1. Validasi konfigurasi siklus aktif
        $konfigurasi = KonfigurasiSiklus::aktif();
        if (! $konfigurasi) {
            throw new \RuntimeException(
                'Belum ada siklus Musrenbang yang aktif. Hubungi Bappeda.'
            );
        }

        // 2. Cek window input
        $hariIni = now()->startOfDay();
        if ($hariIni->lt($konfigurasi->window_mulai) || $hariIni->gt($konfigurasi->window_akhir)) {
            throw new \RuntimeException(
                'Periode pengusulan sudah ditutup. Usulan akan dibuka kembali pada siklus berikutnya.'
            );
        }

        // 3. Tentukan wilayah — jika warga punya id_wilayah, pakai itu
        $idWilayah = $warga->id_wilayah;
        if (! $idWilayah) {
            throw new \RuntimeException(
                'Profil Anda belum memiliki wilayah. Lengkapi profil terlebih dahulu.'
            );
        }

        // 4. Ambil item kamus (nullable)
        $item = null;
        $kategori = null;
        if (! empty($data['id_item_kamus'])) {
            $item = ItemKamusUsulan::where('id', $data['id_item_kamus'])
                ->where('aktif', true)
                ->with('kategori')
                ->first();

            if (! $item) {
                throw new \InvalidArgumentException('Item kamus tidak ditemukan atau tidak aktif.');
            }
            $kategori = $item->kategori;
        }

        return DB::transaction(function () use ($data, $warga, $konfigurasi, $idWilayah, $item, $kategori) {
            // 5. Generate kode AYO
            $kodeAyo = null;
            if ($item) {
                $kodeAyo = $this->kodeAyo->generate($item);
            } else {
                // Fallback: kode AYO khusus untuk pencocokan manual
                $kodeAyo = 'AYO-' . strtoupper(app('tenant')->kode_tenant)
                    . '-' . $konfigurasi->tahun_siklus
                    . '-MANUAL-' . str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
            }

            // 6. Buat usulan
            $usulan = Usulan::create([
                'kode_ayo' => $kodeAyo,
                'tahun_siklus' => $konfigurasi->tahun_siklus,
                'id_warga' => $warga->id,
                'id_wilayah' => $idWilayah,
                'sumber_usulan' => SumberUsulan::KELURAHAN->value,
                'id_item_kamus' => $item?->id,
                'id_kategori_item' => $kategori?->id,
                'permasalahan' => $data['permasalahan'],
                'manfaat' => $data['manfaat'] ?? null,
                'uraian_kelompok_sasaran' => $data['uraian_kelompok_sasaran'] ?? null,
                'sasaran_miskin' => $data['sasaran_miskin'] ?? false,
                'sasaran_difabel' => $data['sasaran_difabel'] ?? false,
                'sasaran_anak' => $data['sasaran_anak'] ?? false,
                'sasaran_perempuan' => $data['sasaran_perempuan'] ?? false,
                'sasaran_lansia' => $data['sasaran_lansia'] ?? false,
                'lokasi_pekerjaan_teks' => $data['lokasi_pekerjaan_teks'] ?? null,
                'lokasi_pekerjaan_sumber' => LokasiSumber::TIDAK_TERSEDIA->value,
                'contact_person' => $data['contact_person'] ?? null,
                'contact_hp' => $data['contact_hp'] ?? $warga->no_hp,
                'status' => StatusUsulan::USULAN_BARU->value,
                'id_konfigurasi_siklus' => $konfigurasi->id,
                'verifikasi_status' => $warga->nik
                    ? VerifikasiStatus::TERVERIFIKASI_NIK->value
                    : VerifikasiStatus::TERVERIFIKASI_OTP->value,
                'mode_tunda' => false,
            ]);

            // 7. Simpan lokasi pelapor (geotag)
            if (! empty($data['lokasi_pelapor_lat']) && ! empty($data['lokasi_pelapor_lng'])) {
                try {
                    $this->geotag->setLokasiPelapor(
                        $usulan,
                        (float) $data['lokasi_pelapor_lat'],
                        (float) $data['lokasi_pelapor_lng'],
                        isset($data['lokasi_pelapor_akurasi']) ? (float) $data['lokasi_pelapor_akurasi'] : null,
                        LokasiSumber::OTOMATIS,
                    );
                } catch (\Throwable $e) {
                    // Geotag gagal tidak menggagalkan submit
                    \Log::warning('Geotag pelapor gagal disimpan', [
                        'usulan_id' => $usulan->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // 8. Generate kode unik warga (untuk cek status tanpa login)
            $this->kodeUnik->generate($usulan);

            // 9. Set SLA awal (7 hari verifikasi kelurahan)
            $this->setSlaAwal($usulan, $konfigurasi);

            // 10. Audit
            $this->audit->create(EntitasAudit::USULAN, $usulan, 'Usulan baru dari warga');

            return $usulan->fresh();
        });
    }

    private function setSlaAwal(Usulan $usulan, KonfigurasiSiklus $konfigurasi): void
    {
        $usulan->forceFill([
            'sla_deadline' => now()->addDays((int) $konfigurasi->sla_verifikasi_kelurahan),
        ])->save();
    }

    /**
     * Ambil daftar kelurahan untuk dropdown (dari tenant aktif).
     */
    public function getDaftarKelurahan()
    {
        return Wilayah::where('level', 'KELURAHAN')
            ->where('aktif', true)
            ->orderBy('nama')
            ->get();
    }
}