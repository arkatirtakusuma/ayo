<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class PengaturanUmum extends Model
{
    use BelongsToTenant;

    protected $table = 'pengaturan_umum';

    protected $fillable = [
        'tenant_id', 'nama_aplikasi', 'tagline_aplikasi', 'logo_aplikasi_path', 'logo_pemda_path', 'aksara_jawa_path',
        'gemini_api_key', 'gemini_chat_model',
        'ai_provider', 
        'openai_api_key', 'openai_chat_model',
        'deepseek_api_key', 'deepseek_chat_model',
        'satudata_proxy_token', 'bps_api_key',
    ];

    // Enkripsi kolom sensitif
    protected $casts = [
        'gemini_api_key' => 'encrypted',
        'openai_api_key' => 'encrypted',
        'deepseek_api_key' => 'encrypted',
        'satudata_proxy_token' => 'encrypted',
        'bps_api_key' => 'encrypted',
    ];

    public static function getData($tenantId)
    {
        return static::firstOrCreate(
            ['tenant_id' => $tenantId],
            ['nama_aplikasi' => 'AYO']
        );
    }

    // =========================================================================
    // HELPER KREDENSIAL (DENGAN FALLBACK)
    // =========================================================================

    public static function getGeminiApiKey($tenantId): ?string
    {
        $setting = static::where('tenant_id', $tenantId)->first();
        return $setting?->gemini_api_key ?: config('services.gemini.api_key');
    }

    public static function getGeminiChatModel($tenantId): string
    {
        $setting = static::where('tenant_id', $tenantId)->first();
        return $setting?->gemini_chat_model ?: config('services.gemini.chat_model', 'gemini-flash-lite-latest');
    }

    public static function getAiProvider($tenantId): string
    {
        $setting = static::where('tenant_id', $tenantId)->first();
        return $setting?->ai_provider ?: 'gemini'; // Default ke gemini
    }

    public static function getOpenAiKey($tenantId): ?string
    {
        $setting = static::where('tenant_id', $tenantId)->first();
        return $setting?->openai_api_key ?: env('OPENAI_API_KEY');
    }

    public static function getOpenAiChatModel($tenantId): string
    {
        $setting = static::where('tenant_id', $tenantId)->first();
        return $setting?->openai_chat_model ?: 'gpt-4o-mini';
    }

    public static function getDeepseekKey($tenantId): ?string
    {
        $setting = static::where('tenant_id', $tenantId)->first();
        return $setting?->deepseek_api_key ?: env('DEEPSEEK_API_KEY');
    }

    public static function getDeepseekChatModel($tenantId): string
    {
        $setting = static::where('tenant_id', $tenantId)->first();
        return $setting?->deepseek_chat_model ?: 'deepseek-chat';
    }

    public static function getSatuDataToken($tenantId): ?string
    {
        $setting = static::where('tenant_id', $tenantId)->first();
        // Sesuai H2, Dataset lebih aman tidak fallback ke .env jika ingin ketat.
        // Tapi untuk backward-compatibility, kita izinkan fallback ke .env dulu.
        return $setting?->satudata_proxy_token ?: config('services.satudata.proxy_token');
    }

    public static function getBpsApiKey($tenantId): ?string
    {
        $setting = static::where('tenant_id', $tenantId)->first();
        return $setting?->bps_api_key ?: config('services.bps.api_key');
    }
}