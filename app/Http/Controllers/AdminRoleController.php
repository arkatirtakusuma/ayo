<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class AdminRoleController extends Controller
{
    public function index()
    {
        $users = User::where('tenant_id', auth()->user()->tenant_id ?? 1)
            ->orderBy('name')
            ->paginate(20);
            
        return view('operator.admin.role', compact('users'));
    }

    public function updateRole(Request $request, $id)
    {
        $request->validate(['role' => 'required|string']);
        
        $user = User::findOrFail($id);
        $user->update(['role' => $request->role]);
        
        return back()->with('sukses', 'Role untuk ' . $user->name . ' berhasil diubah menjadi ' . $request->role);
    }
}