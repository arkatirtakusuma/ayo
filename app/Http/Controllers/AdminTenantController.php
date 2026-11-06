<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminTenantController extends Controller
{
    public function index()
    {
        $tenants = Tenant::orderBy('nama_pemda')->get();
        return view('operator.admin.tenant', compact('tenants'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_pemda' => 'required|string|max:150',
            'domain' => 'required|string|alpha_dash|unique:tenants,domain',
            'label_induk' => 'required|in:Kota,Kabupaten',
            'label_wilayah' => 'required|string|max:50',
            'label_kelurahan' => 'required|string|max:50',
            'label_kampung' => 'required|string|max:50',
            'admin_name' => 'required|string|max:150',
            'admin_email' => 'required|email|unique:users,email',
            'admin_password' => 'required|string|min:6',
        ]);

        try {
            DB::beginTransaction();

            // Generate Kode Tenant
            $kodeTenant = strtoupper(substr($validated['domain'], 0, 3));
            if (Tenant::where('kode_tenant', $kodeTenant)->exists()) {
                $kodeTenant .= rand(10, 99);
            }

            // Buat Tenant
            $tenant = Tenant::create([
                'kode_tenant' => $kodeTenant,
                'nama_pemda' => $validated['nama_pemda'],
                'domain' => $validated['domain'] . '.ayo.test',
                'label_induk' => $validated['label_induk'],
                'label_wilayah' => $validated['label_wilayah'],
                'label_kelurahan' => $validated['label_kelurahan'],
                'label_kampung' => $validated['label_kampung'],
                'warna_primer' => '#2563EB',
                'welcome_title' => 'Selamat Datang di Portal ' . $validated['nama_pemda'],
                'welcome_desc' => 'Mari bersama membangun daerah yang lebih baik.',
                'aktif' => true,
            ]);

            // Buat Admin Bappeda
            User::create([
                'tenant_id' => $tenant->id,
                'name' => $validated['admin_name'],
                'email' => $validated['admin_email'],
                'password' => Hash::make($validated['admin_password']),
                'role' => \App\Enums\Role::BAPPEDA,
                'aktif' => true,
                'verifikasi_identitas' => \App\Enums\MetodeVerifikasi::cases()[0]->value,
            ]);

            DB::commit();
            return back()->with('sukses', 'Tenant berhasil ditambahkan.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menambahkan tenant: ' . $e->getMessage())->withInput();
        }
    }

    public function update(Request $request, Tenant $tenant)
    {
        $validated = $request->validate([
            'nama_pemda' => 'required|string|max:150',
            'domain' => 'required|string|alpha_dash|unique:tenants,domain,' . $tenant->id,
            'label_induk' => 'required|in:Kota,Kabupaten',
            'label_wilayah' => 'required|string|max:50',
            'label_kelurahan' => 'required|string|max:50',
            'label_kampung' => 'required|string|max:50',
        ]);

        try {
            $tenant->update([
                'nama_pemda' => $validated['nama_pemda'],
                'domain' => $validated['domain'] . '.ayo.test',
                'label_induk' => $validated['label_induk'],
                'label_wilayah' => $validated['label_wilayah'],
                'label_kelurahan' => $validated['label_kelurahan'],
                'label_kampung' => $validated['label_kampung'],
            ]);
            return back()->with('sukses', 'Tenant berhasil diperbarui.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal memperbarui tenant: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(Tenant $tenant)
    {
        try {
            // Hati-hati: Pastikan Anda sudah yakin menghapus seluruh data tenant
            $tenant->delete();
            return back()->with('sukses', 'Tenant dan seluruh datanya berhasil dihapus.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menghapus tenant. Pastikan tidak ada relasi data yang mengunci.');
        }
    }

    public function toggleAktif(Tenant $tenant)
    {
        $tenant->update(['aktif' => !$tenant->aktif]);
        $status = $tenant->aktif ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('sukses', "Tenant berhasil {$status}.");
    }
}