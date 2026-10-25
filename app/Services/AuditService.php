<?php

namespace App\Services;

use App\Enums\EntitasAudit;
use App\Enums\JenisAksi;
use App\Models\AuditLog;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditService
{
    /**
     * Field yang tidak boleh masuk audit demi keamanan.
     */
    private const SENSITIVE_FIELDS = [
        'password', 'password_hash', 'remember_token',
        'nik', 'token', 'secret', 'api_key', 'otp', 'otp_code',
    ];

    /**
     * Field yang biasanya membengkak dan tidak relevan untuk audit.
     */
    private const NOISY_FIELDS = [
        'updated_at', 'created_at', 'embedding_vector',
    ];

    // ============================================================
    // METODE INTI
    // ============================================================

    /**
     * Catat satu entri audit log.
     */
    public function log(
        JenisAksi $aksi,
        EntitasAudit $entitas,
        ?int $idEntitas = null,
        ?array $dataLama = null,
        ?array $dataBaru = null,
        ?string $catatan = null,
    ): AuditLog {
        $tenant = app()->bound('tenant') ? app('tenant') : null;

        return AuditLog::create([
            'tenant_id'  => $tenant?->id,
            'aktor'      => Auth::id(),
            'aksi'       => $aksi->value,
            'entitas'    => $entitas->value,
            'id_entitas' => $idEntitas,
            'data_lama'  => $dataLama,
            'data_baru'  => $dataBaru,
            'ip_address' => $this->ipAddress(),
            'user_agent' => $this->userAgent(),
            'waktu'      => now(),
            'catatan'    => $catatan,
        ]);
    }

    // ============================================================
    // SHORTCUT UNTUK AKSI UMUM
    // ============================================================

    /**
     * Log pembuatan model baru. Menyimpan seluruh atribut model.
     */
    public function create(EntitasAudit $entitas, Model $model, ?string $catatan = null): AuditLog
    {
        return $this->log(
            JenisAksi::CREATE,
            $entitas,
            $model->getKey(),
            null,
            $this->sanitize($model->getAttributes()),
            $catatan,
        );
    }

    /**
     * Log perubahan model.
     * Panggil SETELAH $model->save(). Otomatis ambil field yang berubah via getChanges().
     */
    public function update(EntitasAudit $entitas, Model $model, ?string $catatan = null): AuditLog
    {
        $changes = $model->getChanges();
        $original = $model->getOriginal();

        if (empty($changes)) {
            // Tidak ada perubahan berarti — jangan log
            return new AuditLog(); // return dummy agar return type konsisten
        }

        $dataLama = [];
        $dataBaru = [];

        foreach (array_keys($changes) as $field) {
            if (in_array($field, self::NOISY_FIELDS, true)) {
                continue;
            }
            $dataLama[$field] = $original[$field] ?? null;
            $dataBaru[$field] = $changes[$field];
        }

        return $this->log(
            JenisAksi::UPDATE,
            $entitas,
            $model->getKey(),
            $this->sanitize($dataLama),
            $this->sanitize($dataBaru),
            $catatan,
        );
    }

    /**
     * Log penghapusan model. Menyimpan snapshot terakhir sebelum dihapus.
     */
    public function delete(EntitasAudit $entitas, Model $model, ?string $catatan = null): AuditLog
    {
        return $this->log(
            JenisAksi::DELETE,
            $entitas,
            $model->getKey(),
            $this->sanitize($model->getAttributes()),
            null,
            $catatan,
        );
    }

    // ============================================================
    // SHORTCUT DOMAIN-SPESIFIK
    // ============================================================

    public function verifikasi(Model $model, EntitasAudit $entitas, ?string $catatan = null): AuditLog
    {
        return $this->log(
            JenisAksi::VERIFIKASI,
            $entitas,
            $model->getKey(),
            null,
            null,
            $catatan,
        );
    }

    public function tolak(Model $model, EntitasAudit $entitas, ?string $catatan = null): AuditLog
    {
        return $this->log(
            JenisAksi::TOLAK,
            $entitas,
            $model->getKey(),
            null,
            null,
            $catatan,
        );
    }

    public function kembalikan(Model $model, EntitasAudit $entitas, ?string $catatan = null): AuditLog
    {
        return $this->log(
            JenisAksi::KEMBALIKAN,
            $entitas,
            $model->getKey(),
            null,
            null,
            $catatan,
        );
    }

    public function perpanjangan(Model $model, EntitasAudit $entitas, ?string $catatan = null): AuditLog
    {
        return $this->log(
            JenisAksi::PERPANJANGAN,
            $entitas,
            $model->getKey(),
            null,
            null,
            $catatan,
        );
    }

    /**
     * Log akses geotag oleh Admin. Tidak menyimpan koordinat di log,
     * hanya mencatat bahwa Admin melihatnya.
     */
    public function lihatGeotag(Model $usulan): AuditLog
    {
        return $this->log(
            JenisAksi::LIHAT_GEOTAG,
            EntitasAudit::USULAN,
            $usulan->getKey(),
            null,
            null,
            'Admin membuka detail geotag',
        );
    }

    public function import(
        EntitasAudit $entitas,
        ?int $idEntitas = null,
        ?array $ringkasan = null,
        ?string $catatan = null,
    ): AuditLog {
        return $this->log(
            JenisAksi::IMPORT,
            $entitas,
            $idEntitas,
            null,
            $ringkasan,
            $catatan,
        );
    }

    public function export(
        EntitasAudit $entitas,
        ?string $catatan = null,
    ): AuditLog {
        return $this->log(
            JenisAksi::EXPORT,
            $entitas,
            null,
            null,
            null,
            $catatan,
        );
    }

    // ============================================================
    // PEMBACAAN RIWAYAT
    // ============================================================

    /**
     * Ambil riwayat audit untuk entitas tertentu.
     */
    public function riwayat(
        EntitasAudit $entitas,
        int $idEntitas,
        ?Tenant $tenant = null,
    ): Collection {
        $tenant ??= app()->bound('tenant') ? app('tenant') : null;

        return AuditLog::query()
            ->where('tenant_id', $tenant?->id)
            ->where('entitas', $entitas->value)
            ->where('id_entitas', $idEntitas)
            ->orderByDesc('waktu')
            ->get();
    }

    // ============================================================
    // HELPER PRIVAT
    // ============================================================

    /**
     * Buang field sensitif & konversi enum/objek ke tipe primitif
     * agar aman disimpan sebagai JSONB.
     */
    private function sanitize(array $data): array
    {
        $hasil = [];

        foreach ($data as $key => $value) {
            if (in_array($key, self::SENSITIVE_FIELDS, true)) {
                $hasil[$key] = '[REDACTED]';
                continue;
            }

            if (in_array($key, self::NOISY_FIELDS, true)) {
                continue;
            }

            // BackedEnum (mis. StatusUsulan::USULAN_BARU → "USULAN_BARU")
            if ($value instanceof \BackedEnum) {
                $hasil[$key] = $value->value;
                continue;
            }

            // UnitEnum tanpa backing (fallback ke nama)
            if ($value instanceof \UnitEnum) {
                $hasil[$key] = $value->name;
                continue;
            }

            // DateTime → ISO string
            if ($value instanceof \DateTimeInterface) {
                $hasil[$key] = $value->format(DATE_ATOM);
                continue;
            }

            // Model → ambil ID saja (mencegah nested rekursif)
            if ($value instanceof Model) {
                $hasil[$key] = $value->getKey();
                continue;
            }

            // Object lain → coba cast ke string jika ada __toString
            if (is_object($value)) {
                if (method_exists($value, '__toString')) {
                    $hasil[$key] = (string) $value;
                } else {
                    $hasil[$key] = '[OBJECT:' . get_class($value) . ']';
                }
                continue;
            }

            $hasil[$key] = $value;
        }

        return $hasil;
    }

    private function ipAddress(): ?string
    {
        try {
            return Request::ip();
        } catch (\Throwable) {
            return null;
        }
    }

    private function userAgent(): ?string
    {
        try {
            return Request::userAgent();
        } catch (\Throwable) {
            return null;
        }
    }
}