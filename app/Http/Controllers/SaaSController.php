<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SaaSController extends Controller
{
    public function registerForm()
    {
        return view('saas.register');
    }

    public function registerSubmit(Request $request)
    {
        $validated = $request->validate([
            'nama_pemda' => 'required|string|max:150',
            'subdomain' => 'required|string|alpha_dash|min:3|max:20|unique:tenants,domain',
            'admin_name' => 'required|string|max:150',
            'admin_email' => 'required|email|unique:users,email',
            'admin_password' => 'required|string|min:6',
            'label_induk' => 'required|in:Kota,Kabupaten',
            // TAMBAHKAN VALIDASI LABEL BARU
            'label_wilayah' => 'required|string|max:50',
            'label_kelurahan' => 'required|string|max:50',
            'label_kampung' => 'required|string|max:50',
        ]);

        try {
            DB::beginTransaction();

            // 1. Tentukan Kode Tenant (3 huruf pertama dari subdomain)
            $kodeTenant = strtoupper(substr($validated['subdomain'], 0, 3));
            // Pastikan kode unik (jika bentrok, tambahkan angka acak)
            if (Tenant::where('kode_tenant', $kodeTenant)->exists()) {
                $kodeTenant = strtoupper(substr($validated['subdomain'], 0, 3)) . rand(10, 99);
            }

            // 2. GUNAKAN LABEL DARI INPUT FORM (Tidak lagi hardcode)
            $labelWilayah = $validated['label_wilayah'];
            $labelKelurahan = $validated['label_kelurahan'];
            $labelKampung = $validated['label_kampung'];

            // 3. Buat Data Tenant
            $tenant = Tenant::create([
                'kode_tenant' => $kodeTenant,
                'nama_pemda' => $validated['nama_pemda'],
                'domain' => $validated['subdomain'] . '.ayo.test', // Ubah jika domain production
                'label_induk' => $validated['label_induk'],
                'label_wilayah' => $labelWilayah,
                'label_kelurahan' => $labelKelurahan,
                'label_kampung' => $labelKampung,
                'warna_primer' => '#2563EB', // Default biru
                'welcome_title' => 'Selamat Datang di Portal ' . $validated['nama_pemda'],
                'welcome_desc' => 'Mari bersama membangun daerah yang lebih baik.',
                'aktif' => true,
            ]);

            // 4. Buat User Admin untuk Tenant Tersebut
            User::create([
                'tenant_id' => $tenant->id,
                'name' => $validated['admin_name'],
                'email' => $validated['admin_email'],
                'password' => $validated['admin_password'], // Model cast 'hashed' otomatis hash ini
                'role' => \App\Enums\Role::BAPPEDA,
                'aktif' => true,
                'verifikasi_identitas' => \App\Enums\MetodeVerifikasi::cases()[0]->value,
            ]);

            DB::commit();

            // 5. Redirect ke halaman sukses / subdomain baru
            $loginUrl = 'http://' . $tenant->domain . '/operator/masuk';
            return redirect()->away($loginUrl)->with('sukses', 'Pendaftaran berhasil! Silakan login.');

        } catch (\Throwable $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('SaaS Register Error: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Gagal mendaftarkan Pemda: ' . $e->getMessage()])->withInput();
        }
    }
}