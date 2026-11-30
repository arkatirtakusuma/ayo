<?php

namespace App\Http\Controllers;

use App\Models\PengaturanUmum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PengaturanUmumController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        // Proteksi HANYA Bappeda Koordinator / Admin
        if ($user->role !== \App\Enums\Role::ADMIN && !$user->isKoordinatorBappeda()) {
            abort(403, 'Hanya Koordinator Bappeda yang dapat mengakses halaman ini.');
        }

        $tenantId = app()->bound('tenant') ? app('tenant')->id : $user->tenant_id;
        $pengaturan = PengaturanUmum::getData($tenantId);

        return view('operator.setting.umum', compact('pengaturan'));
    }

    public function update(Request $request)
    {
        $user = auth()->user();
        if ($user->role !== \App\Enums\Role::ADMIN && !$user->isKoordinatorBappeda()) {
            abort(403);
        }

        $tenantId = app()->bound('tenant') ? app('tenant')->id : $user->tenant_id;
        $pengaturan = PengaturanUmum::getData($tenantId);

        $request->validate([
            'nama_aplikasi' => 'required|string|max:50',
            'logo_aplikasi' => 'nullable|image|mimes:png,jpg,jpeg|max:5120', // Maks 5MB
            'logo_pemda'    => 'nullable|image|mimes:png,jpg,jpeg|max:5120',
            'aksara_jawa'   => 'nullable|image|mimes:png,jpg,jpeg|max:5120',
        ]);

        $data = ['nama_aplikasi' => $request->nama_aplikasi];

        // Handle Upload Logo Aplikasi
        if ($request->hasFile('logo_aplikasi')) {
            if ($pengaturan->logo_aplikasi_path) Storage::disk('public')->delete($pengaturan->logo_aplikasi_path);
            $data['logo_aplikasi_path'] = $request->file('logo_aplikasi')->store('pengaturan/' . $tenantId, 'public');
        }

        // Handle Upload Logo Pemda
        if ($request->hasFile('logo_pemda')) {
            if ($pengaturan->logo_pemda_path) Storage::disk('public')->delete($pengaturan->logo_pemda_path);
            $data['logo_pemda_path'] = $request->file('logo_pemda')->store('pengaturan/' . $tenantId, 'public');
        }

        // Handle Upload Aksara Jawa
        if ($request->hasFile('aksara_jawa')) {
            if ($pengaturan->aksara_jawa_path) Storage::disk('public')->delete($pengaturan->aksara_jawa_path);
            $data['aksara_jawa_path'] = $request->file('aksara_jawa')->store('pengaturan/' . $tenantId, 'public');
        }

        $pengaturan->update($data);

        return redirect()->route('setting.umum.index')->with('sukses', 'Pengaturan Umum berhasil disimpan.');
    }

    public function sinkronisasiKategori()
    {
        $user = auth()->user();
        if ($user->role !== \App\Enums\Role::ADMIN && !$user->isKoordinatorBappeda()) {
            abort(403);
        }

        $tenantId = app()->bound('tenant') ? app('tenant')->id : $user->tenant_id;
        $count = 0;

        \App\Models\Usulan::where('tenant_id', $tenantId)
            ->whereNotNull('id_item_kamus')
            ->with('itemKamus')
            ->chunk(100, function ($usulans) use (&$count) {
                foreach ($usulans as $usulan) {
                    if ($usulan->itemKamus && $usulan->id_kategori_item !== $usulan->itemKamus->id_kategori_item) {
                        // Gunakan withoutEvents agar tidak memicu observer berulang-ulang
                        \App\Models\Usulan::withoutEvents(function () use ($usulan) {
                            $usulan->update(['id_kategori_item' => $usulan->itemKamus->id_kategori_item]);
                        });
                        $count++;
                    }
                }
            });

        return back()->with('sukses', "Berhasil menyinkronkan kategori untuk {$count} usulan yang bermasalah.");
    }
}