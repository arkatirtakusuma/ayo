<?php

namespace App\Http\Controllers;

use App\Models\Usulan;
use App\Models\Wilayah;
use App\Enums\Role;
use Illuminate\Http\Request;

class PetaUsulanController extends Controller
{
    public function index()
    {
        // Ambil semua kategori aktif di tahun siklus saat ini
        $kategoris = \App\Models\KategoriItem::where('tahun_kamus', tahun_siklus_aktif())
            ->where('aktif', true)
            ->orderBy('nama_kategori')
            ->get(['id', 'nama_kategori']);

        return view('operator.peta-usulan', compact('kategoris'));
    }

    public function api(Request $request)
    {
        $user = auth()->user();

        // Query dasar: Ambil koordinat X (Longitude) dan Y (Latitude) dari PostGIS
        $query = Usulan::query()
            ->select('id', 'kode_ayo', 'nama_item_snapshot', 'status', 'permasalahan', 'id_wilayah', 'id_kategori_item')
            ->selectRaw('ST_X(lokasi_pekerjaan::geometry) as lng, ST_Y(lokasi_pekerjaan::geometry) as lat')
            ->whereNotNull('lokasi_pekerjaan')
            ->with(['wilayah', 'kategoriItem']);

        // 1. Filter Berdasarkan Role (Hierarki Wilayah)
        if ($user->role === Role::OP_KELURAHAN) {
            $query->where('id_wilayah', $user->id_wilayah);
        } elseif ($user->role === Role::OP_KECAMATAN) {
            $kelurahanIds = Wilayah::where('level', 'KELURAHAN')->where('id_induk', $user->id_wilayah)->pluck('id');
            $query->whereIn('id_wilayah', $kelurahanIds);
        } elseif ($user->role === Role::BAPPEDA && !$user->isKoordinatorBappeda()) {
            $allowed = $user->kelurahanDiampu->pluck('id')->toArray();
            $query->whereIn('id_wilayah', $allowed);
        }
        // ADMIN, BAPPEDA Koordinator melihat semua

        // 2. Filter Status & Pencarian (Opsional)
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('q')) {
            $query->where(function($sub) use ($request) {
                $sub->where('kode_ayo', 'ilike', '%'.$request->q.'%')
                    ->orWhere('nama_item_snapshot', 'ilike', '%'.$request->q.'%');
            });
        }

        $usulan = $query->limit(500)->get(); // Batasi 500 agar browser tidak hang

        return response()->json($usulan);
    }

    public function iframe()
    {
        return view('operator.peta-iframe');
    }
}