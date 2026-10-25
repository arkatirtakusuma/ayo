<?php

namespace App\Services;

use App\Enums\LokasiSumber;
use App\Models\Usulan;
use App\Models\WilayahBatas;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GeotagService
{
    // ============================================================
    // LOKASI PELAPOR (privat, hanya admin)
    // ============================================================

    public function setLokasiPelapor(
        Usulan $usulan,
        float $lat,
        float $lng,
        ?float $akurasi = null,
        LokasiSumber $sumber = LokasiSumber::OTOMATIS,
    ): void {
        $this->validasiKoordinat($lat, $lng);

        DB::statement(
            "UPDATE usulan
             SET lokasi_pelapor = ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography,
                 lokasi_pelapor_akurasi_meter = ?,
                 lokasi_pelapor_sumber = ?,
                 lokasi_pelapor_diambil_pada = ?
             WHERE id = ?",
            [$lng, $lat, $akurasi, $sumber->value, now(), $usulan->id]
        );

        $usulan->refresh();
    }

    public function getLokasiPelapor(Usulan $usulan): ?array
    {
        $row = DB::selectOne(
            "SELECT
                ST_Y(lokasi_pelapor::geometry) AS lat,
                ST_X(lokasi_pelapor::geometry) AS lng,
                lokasi_pelapor_akurasi_meter AS akurasi,
                lokasi_pelapor_sumber AS sumber,
                lokasi_pelapor_diambil_pada AS diambil_pada
             FROM usulan WHERE id = ?",
            [$usulan->id]
        );

        if (! $row || $row->lat === null) {
            return null;
        }

        return [
            'lat' => (float) $row->lat,
            'lng' => (float) $row->lng,
            'akurasi' => $row->akurasi !== null ? (float) $row->akurasi : null,
            'sumber' => $row->sumber,
            'diambil_pada' => $row->diambil_pada,
        ];
    }

    // ============================================================
    // LOKASI PEKERJAAN (publik, semua operator)
    // ============================================================

    /**
     * Set lokasi pekerjaan.
     * Jika $lat/$lng null, hanya set teks dan sumber TIDAK_TERSEDIA.
     */
    public function setLokasiPekerjaan(
        Usulan $usulan,
        ?float $lat = null,
        ?float $lng = null,
        ?string $teks = null,
        LokasiSumber $sumber = LokasiSumber::OTOMATIS,
        bool $verifikasiOtomatis = false,
    ): void {
        $adaKoordinat = $lat !== null && $lng !== null;

        if ($adaKoordinat) {
            $this->validasiKoordinat($lat, $lng);
        }

        if (! $adaKoordinat && empty($teks)) {
            throw new \InvalidArgumentException(
                'Minimal harus ada koordinat atau teks lokasi pekerjaan.'
            );
        }

        // Cek otomatis dalam wilayah (jika polygon tersedia)
        $dalamWilayah = null;
        if ($adaKoordinat) {
            $dalamWilayah = $this->cekDalamWilayahOtomatis($lat, $lng);
        }

        if ($adaKoordinat) {
            DB::statement(
                "UPDATE usulan
                 SET lokasi_pekerjaan = ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography,
                     lokasi_pekerjaan_teks = ?,
                     lokasi_pekerjaan_sumber = ?,
                     lokasi_dalam_wilayah = ?,
                     lokasi_pekerjaan_diverifikasi_oleh = ?,
                     lokasi_pekerjaan_diverifikasi_pada = ?
                 WHERE id = ?",
                [
                    $lng, $lat, $teks, $sumber->value,
                    $dalamWilayah,
                    $verifikasiOtomatis ? auth()->id() : null,
                    $verifikasiOtomatis ? now() : null,
                    $usulan->id,
                ]
            );
        } else {
            $usulan->forceFill([
                'lokasi_pekerjaan_teks' => $teks,
                'lokasi_pekerjaan_sumber' => LokasiSumber::TIDAK_TERSEDIA,
                'lokasi_dalam_wilayah' => null,
            ])->save();
        }

        $usulan->refresh();
    }

    public function getLokasiPekerjaan(Usulan $usulan): ?array
    {
        $row = DB::selectOne(
            "SELECT
                ST_Y(lokasi_pekerjaan::geometry) AS lat,
                ST_X(lokasi_pekerjaan::geometry) AS lng,
                lokasi_pekerjaan_teks AS teks,
                lokasi_pekerjaan_sumber AS sumber,
                lokasi_dalam_wilayah AS dalam_wilayah,
                lokasi_pekerjaan_diverifikasi_pada AS diverifikasi_pada
             FROM usulan WHERE id = ?",
            [$usulan->id]
        );

        if (! $row) {
            return null;
        }

        // Jika tidak ada koordinat tapi ada teks, tetap kembalikan
        if ($row->lat === null && ! $row->teks) {
            return null;
        }

        return [
            'lat' => $row->lat !== null ? (float) $row->lat : null,
            'lng' => $row->lng !== null ? (float) $row->lng : null,
            'teks' => $row->teks,
            'sumber' => $row->sumber,
            'dalam_wilayah' => $row->dalam_wilayah !== null ? (bool) $row->dalam_wilayah : null,
            'diverifikasi_pada' => $row->diverifikasi_pada,
        ];
    }

    // ============================================================
    // CEK OTOMATIS DALAM WILAYAH (via polygon)
    // ============================================================

    /**
     * Cek apakah titik berada dalam salah satu polygon wilayah aktif.
     * Return id_wilayah jika ya, null jika tidak atau polygon belum ada.
     */
    public function cekDalamWilayahOtomatis(float $lat, float $lng): ?bool
    {
        $tenantId = app()->bound('tenant') ? app('tenant')->id : null;

        if (! $tenantId) {
            return null;
        }

        // Cek apakah tenant ini sudah punya polygon sama sekali
        $adaPolygon = DB::table('wilayah_batas')
            ->where('tenant_id', $tenantId)
            ->where('aktif', true)
            ->whereNotNull('geom')
            ->exists();

        if (! $adaPolygon) {
            // Belum ada polygon — tidak bisa cek otomatis
            return null;
        }

        $row = DB::selectOne(
            "SELECT id_wilayah
             FROM wilayah_batas
             WHERE tenant_id = ?
               AND aktif = TRUE
               AND geom IS NOT NULL
               AND ST_Contains(
                   geom::geometry,
                   ST_SetSRID(ST_MakePoint(?, ?), 4326)::geometry
               )
             LIMIT 1",
            [$tenantId, $lng, $lat]
        );

        return $row !== null;
    }

    /**
     * Cari wilayah mana yang mengandung titik. Return WilayahBatas atau null.
     */
    public function cariWilayahDariTitik(float $lat, float $lng): ?WilayahBatas
    {
        $tenantId = app()->bound('tenant') ? app('tenant')->id : null;

        if (! $tenantId) {
            return null;
        }

        return WilayahBatas::query()
            ->where('aktif', true)
            ->whereNotNull('geom')
            ->whereRaw(
                'ST_Contains(geom::geometry, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geometry)',
                [$lng, $lat]
            )
            ->first();
    }

    // ============================================================
    // UTIL (tetap ada)
    // ============================================================

    public function hitungJarak(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $radiusBumi = 6371000;
        $lat1r = deg2rad($lat1);
        $lat2r = deg2rad($lat2);
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
           + cos($lat1r) * cos($lat2r) * sin($dLng / 2) ** 2;

        return $radiusBumi * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Cari usulan lain berdasarkan lokasi PEKERJAAN (bukan pelapor).
     */
    public function cariUsulanDalamRadius(
        float $lat,
        float $lng,
        int $radiusMeter = 100,
        ?int $kecualiId = null,
        int $limit = 20,
    ): Collection {
        $this->validasiKoordinat($lat, $lng);

        $tenantId = app()->bound('tenant') ? app('tenant')->id : null;

        if (! $tenantId) {
            throw new \RuntimeException('Tenant tidak ter-bind.');
        }

        $sql = "
            SELECT
                id, kode_ayo, permasalahan, status, id_wilayah,
                ST_Y(lokasi_pekerjaan::geometry) AS lat,
                ST_X(lokasi_pekerjaan::geometry) AS lng,
                ST_Distance(
                    lokasi_pekerjaan,
                    ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography
                ) AS jarak_meter
            FROM usulan
            WHERE tenant_id = ?
              AND lokasi_pekerjaan IS NOT NULL
              AND ST_DWithin(
                  lokasi_pekerjaan,
                  ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography,
                  ?
              )
        ";

        $bindings = [$lng, $lat, $tenantId, $lng, $lat, $radiusMeter];

        if ($kecualiId !== null) {
            $sql .= " AND id != ?";
            $bindings[] = $kecualiId;
        }

        $sql .= " ORDER BY jarak_meter ASC LIMIT ?";
        $bindings[] = $limit;

        return collect(DB::select($sql, $bindings));
    }

    /**
     * Tandai "dalam wilayah" secara manual (override operator).
     */
    public function tandaiDalamWilayah(Usulan $usulan, bool $dalamWilayah): void
    {
        $usulan->forceFill([
            'lokasi_dalam_wilayah' => $dalamWilayah,
            'lokasi_pekerjaan_diverifikasi_oleh' => auth()->id(),
            'lokasi_pekerjaan_diverifikasi_pada' => now(),
        ])->save();
    }

    public function validasiKoordinat(float $lat, float $lng): void
    {
        if ($lat < -90 || $lat > 90) {
            throw new \InvalidArgumentException("Latitude tidak valid: {$lat}.");
        }

        if ($lng < -180 || $lng > 180) {
            throw new \InvalidArgumentException("Longitude tidak valid: {$lng}.");
        }

        if ($lat == 0.0 && $lng == 0.0) {
            throw new \InvalidArgumentException(
                'Koordinat (0, 0) biasanya menandakan GPS tidak tersedia.'
            );
        }
    }

    public function punyaLokasiPekerjaan(Usulan $usulan): bool
    {
        return DB::table('usulan')
            ->where('id', $usulan->id)
            ->where(function ($q) {
                $q->whereNotNull('lokasi_pekerjaan')
                  ->orWhereNotNull('lokasi_pekerjaan_teks');
            })
            ->exists();
    }

    public function getBoundsTenant(): ?array
    {
        $tenantId = app()->bound('tenant') ? app('tenant')->id : null;
        if (! $tenantId) return null;

        $row = DB::selectOne(
            "SELECT
                ST_YMin(ST_Extent(lokasi_pekerjaan::geometry)) AS min_lat,
                ST_XMin(ST_Extent(lokasi_pekerjaan::geometry)) AS min_lng,
                ST_YMax(ST_Extent(lokasi_pekerjaan::geometry)) AS max_lat,
                ST_XMax(ST_Extent(lokasi_pekerjaan::geometry)) AS max_lng
             FROM usulan
             WHERE tenant_id = ? AND lokasi_pekerjaan IS NOT NULL",
            [$tenantId]
        );

        if (! $row || $row->min_lat === null) return null;

        return [
            (float) $row->min_lat,
            (float) $row->min_lng,
            (float) $row->max_lat,
            (float) $row->max_lng,
        ];
    }
}