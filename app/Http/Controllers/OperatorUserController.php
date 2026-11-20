<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Wilayah;
use App\Models\Skpd;
use App\Enums\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class OperatorUserController extends Controller
{
    public function index(Request $request)
    {
        $authUser = auth()->user();
        $tenantId = $authUser->tenant_id;
        
        // ✅ 1. TENTUKAN PREFIX ROUTE BERDASARKAN ROLE
        $prefix = 'operator.bappeda.user'; // Default
        if ($authUser->role === Role::OP_KECAMATAN) {
            $prefix = 'operator.kecamatan.user';
        } elseif ($authUser->role === Role::OP_KELURAHAN) {
            $prefix = 'operator.kelurahan.user';
        } elseif ($authUser->role === Role::ADMIN) {
            $prefix = 'admin.user';
        }

        // 2. Query Dasar
        $query = User::where('tenant_id', $tenantId)->with(['wilayah', 'wilayah.induk', 'kampung', 'skpd', 'kelurahanDiampu']);

        if ($authUser->role === Role::OP_KECAMATAN) {
            $kelurahanIds = Wilayah::where('level', 'KELURAHAN')->where('id_induk', $authUser->id_wilayah)->pluck('id');
            $query->whereIn('id_wilayah', $kelurahanIds)
                  ->whereIn('role', [Role::WARGA, Role::OP_KELURAHAN]);
        } elseif ($authUser->role === Role::OP_KELURAHAN) {
            $query->where('id_wilayah', $authUser->id_wilayah)
                  ->where('role', Role::WARGA);
        } elseif ($authUser->role === Role::BAPPEDA) {
            $query->where('role', '!=', Role::ADMIN);
        }

                // 3. Pencarian
        if ($request->has('q') && $request->q != '') {
            $q = $request->q;
            $query->where(function($sub) use ($q) {
                $sub->where('name', 'ilike', "%{$q}%")
                    ->orWhere('nik', 'ilike', "%{$q}%")
                    ->orWhere('email', 'ilike', "%{$q}%");
            });
        }

        // ✅ 4. Filter Role (BARU)
        if ($request->has('role') && $request->role != '') {
            $query->where('role', $request->role);
        }

        $users = $query->orderBy('name')->paginate(20)->withQueryString();

        // 4. Opsi Dropdown Role
        $availableRoles = [];
        if ($authUser->role === Role::BAPPEDA) {
            $availableRoles = [
                Role::BAPPEDA, 
                Role::EKSEKUTIF, 
                Role::DPR, 
                Role::OP_KECAMATAN, 
                Role::OP_KELURAHAN, 
                Role::OP_SKPD, 
                Role::WARGA
            ];
        } elseif ($authUser->role === Role::OP_KECAMATAN) {
            $availableRoles = [Role::OP_KELURAHAN, Role::WARGA];
        } elseif ($authUser->role === Role::OP_KELURAHAN) {
            $availableRoles = [Role::WARGA];
        }

        // ✅ Query Data Kampung untuk Dropdown
        $kampungs = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KAMPUNG')
            ->where('aktif', true)
            ->orderBy('nama')
            ->get()
            ->groupBy('id_induk');

        // 5. Opsi Dropdown Wilayah/SKPD
        $availableWilayah = [];
        $availableKecamatans = [];
        $availableSkpds = [];

        if ($authUser->role === Role::BAPPEDA) {
            $availableWilayah = Wilayah::where('tenant_id', $tenantId)->where('level', 'KELURAHAN')->orderBy('nama')->get();
            $availableKecamatans = Wilayah::where('tenant_id', $tenantId)->where('level', 'KECAMATAN')->orderBy('nama')->get();
            $availableSkpds = Skpd::where('tenant_id', $tenantId)->orderBy('nama')->get();
        } elseif ($authUser->role === Role::OP_KECAMATAN) {
            $availableWilayah = Wilayah::where('id_induk', $authUser->id_wilayah)->orderBy('nama')->get();
        } else {
            $availableWilayah = Wilayah::where('id', $authUser->id_wilayah)->get();
        }

        // ✅ 2. KIRIM $prefix KE VIEW (Baik via AJAX maupun render normal)
        if ($request->ajax()) {
            return view('operator.user._table', compact('users', 'prefix'))->render();
        }

        return view('operator.user.index', compact('users', 'availableRoles', 'availableWilayah', 'availableKecamatans', 'availableSkpds', 'prefix', 'kampungs'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email',
            'nik' => 'nullable|string|size:16|unique:users,nik',
            'password' => 'required|string|min:6',
            'role' => 'required|string',
            'id_wilayah_kelurahan' => 'nullable|exists:wilayah,id',
            'id_wilayah_kecamatan' => 'nullable|exists:wilayah,id',
            'id_skpd' => 'nullable|exists:skpd,id',
            'is_koordinator' => 'boolean',
            'assigned_wilayah' => 'nullable|array',
            'assigned_wilayah.*' => 'exists:wilayah,id',
            'id_kampung' => 'nullable|exists:wilayah,id',
        ]);

        $authUser = auth()->user();

        // Proteksi berjenjang
        if ($authUser->role === Role::OP_KELURAHAN && $request->role !== Role::WARGA->value) abort(403);
        if ($authUser->role === Role::OP_KECAMATAN && !in_array($request->role, [Role::WARGA->value, Role::OP_KELURAHAN->value])) abort(403);

        // Tentukan wilayah/skpd berdasarkan role
        $idWilayah = null;
        $idSkpd = null;

        if ($request->role === Role::WARGA->value || $request->role === Role::OP_KELURAHAN->value) {
            $idWilayah = $request->id_wilayah_kelurahan;
        } elseif ($request->role === Role::OP_KECAMATAN->value) {
            $idWilayah = $request->id_wilayah_kecamatan;
        } elseif ($request->role === Role::OP_SKPD->value) {
            $idSkpd = $request->id_skpd;
        }
        // BAPPEDA, EKSEKUTIF, DPR -> idWilayah & idSkpd null

        // Khusus OpKel yang membuat Warga, paksa wilayahnya sendiri
        if ($authUser->role === Role::OP_KELURAHAN) {
            $idWilayah = $authUser->id_wilayah;
        }

        $user = User::create([
            'tenant_id' => $authUser->tenant_id,
            'name' => $request->name,
            'email' => $request->email,
            'nik' => $request->nik,
            'password' => $request->password,
            'role' => $request->role,
            'id_wilayah' => $idWilayah,
            'id_skpd' => $idSkpd,
            'is_koordinator' => $request->role === Role::BAPPEDA->value ? $request->has('is_koordinator') : false,
            'alamat' => $request->role === Role::WARGA->value ? $request->alamat : null,
            'rt' => $request->role === Role::WARGA->value ? $request->rt : null,
            'rw' => $request->role === Role::WARGA->value ? $request->rw : null,
            'no_hp' => $request->role === Role::WARGA->value ? $request->no_hp : null,
            'id_kampung' => $request->role === Role::WARGA->value ? $request->id_kampung : null,
            'aktif' => true,
            'verifikasi_identitas' => \App\Enums\MetodeVerifikasi::BELUM->value,
        ]);

        // Sync pivot Bappeda
        if ($request->role === Role::BAPPEDA->value) {
            if ($request->has('is_koordinator') && $request->is_koordinator) {
                $user->kelurahanDiampu()->sync([]); 
            } else {
                $user->kelurahanDiampu()->sync($request->input('assigned_wilayah', []));
            }
        }

        return back()->with('sukses', 'User berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $authUser = auth()->user();
        $targetUser = User::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email,' . $id,
            'nik' => 'nullable|string|size:16|unique:users,nik,' . $id,
            'password' => 'nullable|string|min:6',
            'role' => 'required|string',
            'id_wilayah_kelurahan' => 'nullable|exists:wilayah,id',
            'id_wilayah_kecamatan' => 'nullable|exists:wilayah,id',
            'id_skpd' => 'nullable|exists:skpd,id',
            'is_koordinator' => 'boolean',
            'assigned_wilayah' => 'nullable|array',
            'assigned_wilayah.*' => 'exists:wilayah,id',
            'verifikasi_identitas' => 'nullable|string|in:NIK,OTP,BELUM',
            'id_kampung' => 'nullable|exists:wilayah,id',
        ]);

        // Proteksi berjenjang
        if ($authUser->role === Role::OP_KELURAHAN && ($targetUser->role !== Role::WARGA || $targetUser->id_wilayah !== $authUser->id_wilayah)) abort(403);
        if ($authUser->role === Role::OP_KECAMATAN) {
            $kelurahanIds = Wilayah::where('id_induk', $authUser->id_wilayah)->pluck('id');
            if (!in_array($targetUser->id_wilayah, $kelurahanIds) || !in_array($targetUser->role, [Role::WARGA, Role::OP_KELURAHAN])) abort(403);
        }

        // Tentukan wilayah/skpd berdasarkan role
        $idWilayah = null;
        $idSkpd = null;

        if ($request->role === Role::WARGA->value || $request->role === Role::OP_KELURAHAN->value) {
            $idWilayah = $request->id_wilayah_kelurahan;
        } elseif ($request->role === Role::OP_KECAMATAN->value) {
            $idWilayah = $request->id_wilayah_kecamatan;
        } elseif ($request->role === Role::OP_SKPD->value) {
            $idSkpd = $request->id_skpd;
        }

        if ($authUser->role === Role::OP_KELURAHAN) {
            $idWilayah = $authUser->id_wilayah;
        }

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'nik' => $request->nik,
            'role' => $request->role,
            'id_wilayah' => $idWilayah,
            'id_skpd' => $idSkpd,
            'is_koordinator' => $request->role === Role::BAPPEDA->value ? $request->has('is_koordinator') : false,
        ];

        // Field khusus warga
        if ($request->role === Role::WARGA->value && $request->filled('verifikasi_identitas')) {
            $data['verifikasi_identitas'] = $request->verifikasi_identitas;
        }
        
        if ($request->role === Role::WARGA->value) {
            $data['alamat'] = $request->alamat;
            $data['rt'] = $request->rt;
            $data['rw'] = $request->rw;
            $data['no_hp'] = $request->no_hp;
            $data['id_kampung'] = $request->id_kampung;
        }

        // Password hanya diubah jika diisi
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $targetUser->update($data);

        // Sync pivot Bappeda
        if ($request->role === Role::BAPPEDA->value) {
            if ($request->has('is_koordinator') && $request->is_koordinator) {
                $targetUser->kelurahanDiampu()->sync([]); 
            } else {
                $targetUser->kelurahanDiampu()->sync($request->input('assigned_wilayah', []));
            }
        } else {
            // Jika role diubah menjadi selain BAPPEDA, hapus penugasan wilayahnya
            $targetUser->kelurahanDiampu()->sync([]);
        }

        return back()->with('sukses', 'Data user berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $authUser = auth()->user();
        $targetUser = User::findOrFail($id);

        if ($authUser->id === $targetUser->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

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

        if ($authUser->id === $targetUser->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        if ($authUser->role === Role::OP_KELURAHAN && ($targetUser->role !== Role::WARGA || $targetUser->id_wilayah !== $authUser->id_wilayah)) abort(403);
        
        if ($authUser->role === Role::OP_KECAMATAN) {
            $kelurahanIds = Wilayah::where('id_induk', $authUser->id_wilayah)->pluck('id');
            if (!in_array($targetUser->id_wilayah, $kelurahanIds) || !in_array($targetUser->role, [Role::WARGA, Role::OP_KELURAHAN])) abort(403);
        }

        $targetUser->update(['aktif' => !$targetUser->aktif]);
        return back()->with('sukses', 'Status verifikasi user berhasil diubah.');
    }
}