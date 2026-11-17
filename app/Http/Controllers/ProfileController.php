<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $wilayahs = \App\Models\Wilayah::where('level', 'KELURAHAN')
            ->where('tenant_id', $user->tenant_id)
            ->where('aktif', true)
            ->get();

        $kampungs = \App\Models\Wilayah::where('level', 'KAMPUNG')
            ->where('tenant_id', $user->tenant_id)
            ->where('aktif', true)
            ->orderBy('nama')
            ->get()
            ->groupBy('id_induk');

        return view('profil.index', compact('user', 'wilayahs', 'kampungs'));
    }

    public function updateProfile(Request $request)
    {
        $user = auth()->user();

        // Validasi input
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'no_hp' => 'required|string|max:20',
            'email' => [
                'nullable',
                'email',
                'max:150',
                // Email harus unik, KECUALI untuk user yang sedang login ini
                Rule::unique('users')->ignore($user->id),
            ],
            'alamat' => 'required|string|max:255',
            'rt' => 'required|string|max:5',
            'rw' => 'required|string|max:5',
            'id_wilayah' => [
                'required',
                Rule::exists('wilayah', 'id')->where(function ($query) use ($user) {
                    return $query->where('tenant_id', $user->tenant_id)
                                 ->where('level', 'KELURAHAN');
                }),
            ],
            'id_kampung' => [
                'nullable',
                Rule::exists('wilayah', 'id')->where(function ($query) use ($user) {
                    return $query->where('tenant_id', $user->tenant_id)
                                 ->where('level', 'KAMPUNG');
                }),
            ],
        ]);

        try {
            // Update data user
            $user->update([
                'name' => $validated['name'],
                'no_hp' => $validated['no_hp'],
                'email' => $validated['email'],
                'alamat' => $validated['alamat'],
                'rt' => $validated['rt'],
                'rw' => $validated['rw'],
                'id_wilayah' => $validated['id_wilayah'],
                'id_kampung' => $validated['id_kampung'] ?? null,
            ]);

            return back()->with('sukses', 'Informasi profil berhasil diperbarui.');
        } catch (\Throwable $e) {
            \Log::error('Gagal update profil: ' . $e->getMessage());
            return back()->with('error', 'Terjadi kesalahan sistem saat menyimpan data.')->withInput();
        }
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:6|confirmed',
        ]);

        auth()->user()->update([
            'password' => $request->password // Model cast 'hashed' otomatis hash ini
        ]);

        return back()->with('sukses', 'Password berhasil diubah.');
    }
}