<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';
    protected $fillable = ['tenant_id', 'key', 'value'];

    /**
     * Daftar key yang harus dienkripsi sebelum disimpan ke DB.
     */
    protected static array $encryptedKeys = [
        'mail_password',
    ];

    /**
     * Get nilai pengaturan untuk tenant tertentu.
     * Otomatis dekripsi jika key termasuk dalam $encryptedKeys.
     */
    public static function get(int $tenantId, string $key, $default = null)
    {
        $setting = static::where('tenant_id', $tenantId)->where('key', $key)->first();
        if (!$setting || $setting->value === null) return $default;

        if (in_array($key, static::$encryptedKeys)) {
            try {
                return Crypt::decryptString($setting->value);
            } catch (\Throwable $e) {
                // Fallback jika data lama disimpan plaintext
                return $setting->value;
            }
        }
        return $setting->value;
    }

    /**
     * Set nilai pengaturan. Otomatis enkripsi jika diperlukan.
     */
    public static function set(int $tenantId, string $key, $value): void
    {
        $isEncrypted = in_array($key, static::$encryptedKeys);
        $stored = $isEncrypted && $value !== null ? Crypt::encryptString((string) $value) : $value;

        static::updateOrCreate(
            ['tenant_id' => $tenantId, 'key' => $key],
            ['value' => $stored]
        );
    }

    /**
     * Ambil semua pengaturan mail untuk tenant sebagai array.
     */
    public static function getMailConfig(int $tenantId): array
    {
        $keys = [
            'mail_mailer', 'mail_host', 'mail_port', 'mail_username',
            'mail_password', 'mail_encryption', 'mail_from_address', 'mail_from_name',
        ];
        $result = [];
        foreach ($keys as $k) {
            $result[$k] = static::get($tenantId, $k);
        }
        return $result;
    }
}