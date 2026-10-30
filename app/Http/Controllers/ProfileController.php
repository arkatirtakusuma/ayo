<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $wilayahs = \App\Models\Wilayah::where('level', 'KELURAHAN')
            ->where('tenant_id', $user->tenant_id)
            ->where('aktif', true)
            ->get();
            
        return view('profil.index', compact('user', 'wilayahs'));
    }

    public function updateProfile(Request $request)
    {
        $user = auth()->user();
        
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'alamat' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'no_hp' => 'nullable|string|max:20',
            'nik' => 'nullable|string|size:16|unique:users,nik,' . $user->id,
            'rt' => 'nullable|string|max:5',  // <-- Pastikan ini ada
            'rw' => 'nullable|string|max:5',  // <-- Pastikan ini ada
            'id_wilayah' => 'nullable|exists:wilayah,id',
        ]);

        $user->update($validated);

        return back()->with('sukses', 'Profil berhasil diperbarui.');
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