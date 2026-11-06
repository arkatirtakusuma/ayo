<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Wilayah;
use App\Enums\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class OperatorUserController extends Controller
{
    public function index(Request $request)
    {
        $authUser = auth()->user();
        $tenantId = $authUser->tenant_id;

        // PROTEKSI: Staf Bappeda tidak boleh akses Manajemen User
        if ($authUser->role === Role::BAPPEDA && !$authUser->isKoordinatorBappeda()) {
            abort(403, 'Hanya Koordinator Bappeda yang dapat mengelola user.');
        }
        
        // 1. Query Dasar dengan Filter Hierarki
        $query = User::where('tenant_id', $tenantId)->with('wilayah');

        if ($authUser->role === Role::OP_KECAMATAN) {
            $kelurahanIds = Wilayah::where('level', 'KELURAHAN')->where('id_induk', $authUser->id_wilayah)->pluck('id');
            $query->whereIn('id_wilayah', $kelurahanIds)
                  ->whereIn('role', [Role::WARGA, Role::OP_KELURAHAN]);
        } elseif ($authUser->role === Role::OP_KELURAHAN) {
            $query->where('id_wilayah', $authUser->id_wilayah)
                  ->where('role', Role::WARGA);
        } elseif ($authUser->role === Role::BAPPEDA) {
            $query->where('role', '!=', Role::ADMIN); // Bappeda tidak bisa lihat Super Admin
        }

        // 2. Fitur Pencarian
        if ($request->has('q') && $request->q != '') {
            $q = $request->q;
            $query->where(function($sub) use ($q) {
                $sub->where('name', 'ilike', "%{$q}%")
                    ->orWhere('nik', 'ilike', "%{$q}%")
                    ->orWhere('email', 'ilike', "%{$q}%");
            });
        }

        $users = $query->orderBy('name')->paginate(20)->withQueryString();

        // 3. Opsi Dropdown Role (Berdasarkan siapa yang login)
        $availableRoles = [];
        if ($authUser->role === Role::BAPPEDA) {
            // Tambahkan Role::BAPPEDA agar Admin Bappeda bisa membuat staf Bappeda baru
            $availableRoles = [Role::BAPPEDA, Role::OP_KECAMATAN, Role::OP_KELURAHAN, Role::OP_SKPD, Role::WARGA];
        } elseif ($authUser->role === Role::OP_KECAMATAN) {
            $availableRoles = [Role::OP_KELURAHAN, Role::WARGA];
        } elseif ($authUser->role === Role::OP_KELURAHAN) {
            $availableRoles = [Role::WARGA];
        }

        // 4. Opsi Dropdown Wilayah (Berdasarkan siapa yang login)
        $availableWilayah = [];
        if ($authUser->role === Role::BAPPEDA) {
            $availableWilayah = Wilayah::where('tenant_id', $tenantId)->where('level', 'KELURAHAN')->get();
        } elseif ($authUser->role === Role::OP_KECAMATAN) {
            $availableWilayah = Wilayah::where('id_induk', $authUser->id_wilayah)->get();
        } else {
            $availableWilayah = Wilayah::where('id', $authUser->id_wilayah)->get();
        }

        if ($request->ajax()) {
            return view('operator.user._table', compact('users'))->render();
        }

        return view('operator.user.index', compact('users', 'availableRoles', 'availableWilayah'));
    }

    public function store(Request $request)
    {
        // PROTEKSI: Staf Bappeda tidak boleh akses Manajemen User
        if ($authUser->role === Role::BAPPEDA && !$authUser->isKoordinatorBappeda()) {
            abort(403, 'Hanya Koordinator Bappeda yang dapat mengelola user.');
        }
        
        $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email',
            'nik' => 'nullable|string|size:16|unique:users,nik',
            'password' => 'required|string|min:6',
            'role' => 'required|string',
            'id_wilayah' => 'nullable|exists:wilayah,id',
            'is_koordinator' => 'boolean',
            'assigned_wilayah' => 'nullable|array',
            'assigned_wilayah.*' => 'exists:wilayah,id',
        ]);

        $authUser = auth()->user();

        // Keamanan: Pastikan yang login berhak membuat role ini
        if ($authUser->role === Role::OP_KELURAHAN && $request->role !== Role::WARGA->value) abort(403);
        if ($authUser->role === Role::OP_KECAMATAN && !in_array($request->role, [Role::WARGA->value, Role::OP_KELURAHAN->value])) abort(403);

        // Tentukan wilayah (Kecamatan/Kelurahan hanya bisa assign wilayah di bawahnya)
        $idWilayah = $request->id_wilayah;
        
        if ($request->role === Role::BAPPEDA->value) {
            $idWilayah = null; // Bappeda tidak terikat ke satu wilayah (bisa lintas wilayah)
        } elseif ($authUser->role === Role::OP_KELURAHAN) {
            $idWilayah = $authUser->id_wilayah; // Paksa ke kelurahan sendiri
        } elseif ($authUser->role === Role::OP_KECAMATAN) {
            // Pastikan kelurahan yang dipilih ada di bawah kecamatan ini
            $isValid = Wilayah::where('id', $idWilayah)->where('id_induk', $authUser->id_wilayah)->exists();
            if (!$isValid) return back()->with('error', 'Wilayah tidak valid untuk ' . label_wilayah_lower() . ' Anda.');
        }

        $user = User::create([
            'tenant_id' => $authUser->tenant_id,
            'name' => $request->name,
            'email' => $request->email,
            'nik' => $request->nik,
            'password' => $request->password,
            'role' => $request->role,
            'id_wilayah' => $idWilayah,
            'is_koordinator' => $request->role === Role::BAPPEDA->value ? $request->has('is_koordinator') : false,
            'aktif' => true,
            'verifikasi_identitas' => \App\Enums\MetodeVerifikasi::cases()[0]->value,
        ]);

        // Simpan penugasan wilayah (hanya untuk staf BAPPEDA, bukan koordinator)
        if ($request->role === Role::BAPPEDA->value && !$request->has('is_koordinator')) {
            $user->kelurahanDiampu()->sync($request->input('assigned_wilayah', []));
        }

        return back()->with('sukses', 'User berhasil ditambahkan.');
    }

    public function destroy($id)
    {
        $authUser = auth()->user();
        $targetUser = User::findOrFail($id);

        // PROTEKSI: Staf Bappeda tidak boleh akses Manajemen User
        if ($authUser->role === Role::BAPPEDA && !$authUser->isKoordinatorBappeda()) {
            abort(403, 'Hanya Koordinator Bappeda yang dapat mengelola user.');
        }

        // Tidak boleh menghapus diri sendiri
        if ($authUser->id === $targetUser->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        // Keamanan Berjenjang
        if ($authUser->role === Role::OP_KELURAHAN) {
            if ($targetUser->role !== Role::WARGA || $targetUser->id_wilayah !== $authUser->id_wilayah) abort(403);
        }
        
        if ($authUser->role === Role::OP_KECAMATAN) {
            $kelurahanIds = Wilayah::where('id_induk', $authUser->id_wilayah)->pluck('id');
            if (!in_array($targetUser->id_wilayah, $kelurahanIds) || !in_array($targetUser->role, [Role::WARGA, Role::OP_KELURAHAN])) abort(403);
        }

        $targetUser->delete();
        return back()->with('sukses', 'User berhasil dihapus.');
    }

    public function toggleAktif($id)
    {
        $authUser = auth()->user();
        $targetUser = User::findOrFail($id);

        // PROTEKSI: Staf Bappeda tidak boleh akses Manajemen User
        if ($authUser->role === Role::BAPPEDA && !$authUser->isKoordinatorBappeda()) {
            abort(403, 'Hanya Koordinator Bappeda yang dapat mengelola user.');
        }

        if ($authUser->id === $targetUser->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        // Keamanan Berjenjang
        if ($authUser->role === Role::OP_KELURAHAN && ($targetUser->role !== Role::WARGA || $targetUser->id_wilayah !== $authUser->id_wilayah)) abort(403);
        
        if ($authUser->role === Role::OP_KECAMATAN) {
            $kelurahanIds = Wilayah::where('id_induk', $authUser->id_wilayah)->pluck('id');
            if (!in_array($targetUser->id_wilayah, $kelurahanIds) || !in_array($targetUser->role, [Role::WARGA, Role::OP_KELURAHAN])) abort(403);
        }

        $targetUser->update(['aktif' => !$targetUser->aktif]);
        return back()->with('sukses', 'Status verifikasi user berhasil diubah.');
    }
}