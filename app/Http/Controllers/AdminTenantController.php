<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\Request;

class AdminTenantController extends Controller
{
    public function index()
    {
        // Gunakan nama_pemda untuk sorting
        $tenants = Tenant::orderBy('nama_pemda')->paginate(10);
        return view('operator.admin.tenant', compact('tenants'));
    }
}