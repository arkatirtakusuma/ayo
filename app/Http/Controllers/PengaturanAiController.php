<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PengaturanUmum;

class PengaturanAiController extends Controller
{
    // Cek Otorisasi: Hanya Admin atau Bappeda Koordinator
    private function authorizeAccess()
    {
        $user = auth()->user();
        if ($user->role === \App\Enums\Role::ADMIN || ($user->role === \App\Enums\Role::BAPPEDA && $user->isKoordinatorBappeda())) {
            return true;
        }
        abort(403, 'Anda tidak memiliki akses ke halaman ini.');
    }

    public function index()
    {
        $this->authorizeAccess();
        $tenantId = auth()->user()->tenant_id;
        $setting = PengaturanUmum::getData($tenantId);

        return view('operator.bappeda.pengaturan-ai', compact('setting'));
    }

    public function update(Request $request)
    {
        $this->authorizeAccess();
        $tenantId = auth()->user()->tenant_id;
        $setting = PengaturanUmum::getData($tenantId);

        $payload = [];

        if ($request->filled('ai_provider')) $payload['ai_provider'] = $request->ai_provider;
        
        if ($request->filled('gemini_api_key')) $payload['gemini_api_key'] = $request->gemini_api_key;
        if ($request->filled('gemini_chat_model')) $payload['gemini_chat_model'] = $request->gemini_chat_model;

        if ($request->filled('openai_api_key')) $payload['openai_api_key'] = $request->openai_api_key;
        if ($request->filled('openai_chat_model')) $payload['openai_chat_model'] = $request->openai_chat_model;

        if ($request->filled('deepseek_api_key')) $payload['deepseek_api_key'] = $request->deepseek_api_key;
        if ($request->filled('deepseek_chat_model')) $payload['deepseek_chat_model'] = $request->deepseek_chat_model;

        if ($request->filled('satudata_proxy_token')) $payload['satudata_proxy_token'] = $request->satudata_proxy_token;
        if ($request->filled('bps_api_key')) $payload['bps_api_key'] = $request->bps_api_key;

        if (!empty($payload)) {
            $setting->update($payload);
        }

        return back()->with('sukses', 'Pengaturan kredensial berhasil diperbarui.');
    }

    // Fungsi untuk mereset (menghapus) key tertentu agar kembali menggunakan .env
    public function reset($field)
    {
        $this->authorizeAccess();
        $tenantId = auth()->user()->tenant_id;
        $setting = PengaturanUmum::getData($tenantId);

        $allowedFields = [
            'gemini_api_key', 'gemini_chat_model', 
            'openai_api_key', 'openai_chat_model',
            'deepseek_api_key', 'deepseek_chat_model',
            'satudata_proxy_token', 'bps_api_key'
        ];
        
        if (in_array($field, $allowedFields)) {
            $setting->update([$field => null]);
            return back()->with('sukses', "Kredensial $field berhasil direset ke default (.env).");
        }

        return back()->with('error', 'Field tidak valid.');
    }

    public function reembed()
    {
        $this->authorizeAccess();
        $tenantId = auth()->user()->tenant_id;
        $cacheKey = "reembed_progress_{$tenantId}";

        // Reset status progress di cache
        \Illuminate\Support\Facades\Cache::put($cacheKey, ['status' => 'QUEUED', 'percentage' => 0, 'message' => 'Menambahkan ke antrean...'], now()->addHours(2));

        \App\Jobs\ReembedDataJob::dispatch($tenantId);

        return response()->json(['status' => 'success']);
    }

    public function checkReembedProgress()
    {
        $this->authorizeAccess();
        $tenantId = auth()->user()->tenant_id;
        $progress = \Illuminate\Support\Facades\Cache::get("reembed_progress_{$tenantId}", ['status' => 'IDLE', 'percentage' => 0, 'message' => 'Idle']);
        
        return response()->json($progress);
    }

    public function runWorker()
    {
        $this->authorizeAccess();
        set_time_limit(0); // Hilangkan batas waktu eksekusi
        
        \Illuminate\Support\Facades\Artisan::call('queue:work', [
            '--stop-when-empty' => true,
            '--tries' => 1,
            '--quiet' => true
        ]);
        
        return response()->json(['status' => 'done']);
    }
}