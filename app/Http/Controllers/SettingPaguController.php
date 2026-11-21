<?php

namespace App\Http\Controllers;

use App\Models\PaguKelurahan;
use App\Models\Wilayah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingPaguController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        
        // Pastikan hanya BAPPEDA Koordinator yang bisa akses
        if ($user->role !== \App\Enums\Role::BAPPEDA || !$user->is_koordinator) {
            abort(403, 'Hanya Koordinator Bappeda yang dapat mengatur Pagu.');
        }

        $tenantId = app()->bound('tenant') ? app('tenant')->id : $user->tenant_id;
        $tahunAktif = tahun_siklus_aktif();

        $paguGlobal = PaguKelurahan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif)
            ->whereNull('id_wilayah')
            ->first();

        $paguPerKelurahan = PaguKelurahan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif)
            ->whereNotNull('id_wilayah')
            ->get()
            ->keyBy('id_wilayah');

        $kelurahans = Wilayah::where('tenant_id', $tenantId)
            ->where('level', 'KELURAHAN')
            ->orderBy('nama')
            ->get();

        // ✅ Baca langsung dari database (Source of Truth)
        $konfigurasi = \App\Models\KonfigurasiSiklus::where('tahun_siklus', $tahunAktif)->first();
        $mode = $konfigurasi->mode_pagu ?? 'sama_rata';

        return view('operator.setting.pagu', compact(
            'tahunAktif', 'paguGlobal', 'paguPerKelurahan', 'kelurahans', 'mode'
        ));
    }

    public function simpan(Request $request)
    {
        $user = auth()->user();
        if ($user->role !== \App\Enums\Role::BAPPEDA || !$user->is_koordinator) {
            abort(403);
        }

        // ✅ BERSIHKAN TITIK RIBUAN SEBELUM VALIDASI
        $input = $request->all();
        
        if (isset($input['nominal_sama'])) {
            $input['nominal_sama'] = str_replace('.', '', $input['nominal_sama']);
        }
        
        if (isset($input['nominal_kelurahan']) && is_array($input['nominal_kelurahan'])) {
            foreach ($input['nominal_kelurahan'] as $id => $val) {
                $cleanVal = str_replace('.', '', $val);
                $input['nominal_kelurahan'][$id] = $cleanVal === '' ? 0 : $cleanVal;
            }
        }
        
        $request->merge($input);

        $validated = $request->validate([
            'mode' => 'required|in:sama_rata,berbeda',
            'nominal_sama' => 'nullable|numeric|min:0',
            'nominal_kelurahan' => 'nullable|array',
            'nominal_kelurahan.*' => 'nullable|numeric|min:0',
        ]);

        $tenantId = app()->bound('tenant') ? app('tenant')->id : $user->tenant_id;
        $tahunAktif = tahun_siklus_aktif();

        DB::transaction(function () use ($validated, $tenantId, $tahunAktif) {
            if ($validated['mode'] === 'sama_rata') {
                // ✅ Hanya update/create data SAMA RATA (id_wilayah NULL)
                PaguKelurahan::updateOrCreate(
                    [
                        'tenant_id' => $tenantId, 
                        'tahun_siklus' => $tahunAktif, 
                        'id_wilayah' => null
                    ],
                    [
                        'nominal' => (int) ($validated['nominal_sama'] ?? 0)
                    ]
                );
            } else {
                // ✅ Hanya hapus & buat ulang data BERBEDA (id_wilayah NOT NULL)
                PaguKelurahan::where('tenant_id', $tenantId)
                    ->where('tahun_siklus', $tahunAktif)
                    ->whereNotNull('id_wilayah')
                    ->delete();

                $nominalArray = $validated['nominal_kelurahan'] ?? [];
                foreach ($nominalArray as $idWilayah => $nominal) {
                    PaguKelurahan::create([
                        'tenant_id' => $tenantId,
                        'tahun_siklus' => $tahunAktif,
                        'id_wilayah' => $idWilayah,
                        'nominal' => (int) $nominal,
                    ]);
                }
            }
            
            // ✅ Simpan mode yang aktif ke tabel KonfigurasiSiklus
            \App\Models\KonfigurasiSiklus::updateOrCreate(
                [
                    'tahun_siklus' => $tahunAktif
                ],
                [
                    'mode_pagu' => $validated['mode']
                ]
            );
            
            // Simpan ke session untuk tampilan UI
            session(['mode_pagu_' . $tahunAktif => $validated['mode']]);
        });

        return back()->with('sukses', 'Pengaturan Pagu berhasil disimpan.');
    }
}