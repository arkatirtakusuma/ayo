<?php

namespace App\Http\Controllers;

use App\Models\Usulan;
use App\Models\Wilayah;
use App\Models\KategoriItem;
use App\Enums\Role;
use Illuminate\Http\Request;

class PetaUsulanController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $kategoris = KategoriItem::where('tahun_kamus', tahun_siklus_aktif())
            ->where('aktif', true)
            ->orderBy('nama_kategori')
            ->get(['id', 'nama_kategori']);

        $kelurahans = collect();
        if ($user->role === Role::OP_KECAMATAN) {
            $kelurahans = Wilayah::where('level', 'KELURAHAN')
                ->where('id_induk', $user->id_wilayah)
                ->orderBy('nama')
                ->get(['id', 'nama']);
        }

        $tahunTersedia = Usulan::where('tenant_id', $user->tenant_id)
            ->distinct()
            ->orderByDesc('tahun_siklus')
            ->pluck('tahun_siklus');
        $tahunAktif = tahun_siklus_aktif();
        if (!$tahunTersedia->contains($tahunAktif)) {
            $tahunTersedia->push($tahunAktif);
        }
        $tahunTersedia = $tahunTersedia->sortDesc()->values();

        // === GeoJSON URLs (route serving, bukan asset langsung) ===
        $kodeTenant = strtolower(app()->bound('tenant') ? app('tenant')->kode_tenant : 'yog');
        $urlGeoKampung = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kampung.geojson']);
        $urlGeoKelurahan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kelurahan.geojson']);
        $urlGeoKecamatan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kecamatan.geojson']);

        // === Filter batas wilayah per role (kosongkan jika role tidak punya wilayah spesifik) ===
        // === Filter batas wilayah per role ===
        $filterKelurahan = null;
        $filterKecamatan = null;
        $allowedKelurahanNames = [];   // ← BARU
        if ($user->role === Role::OP_KELURAHAN) {
            $filterKelurahan = $user->wilayah?->nama;
            $filterKecamatan = $user->wilayah?->induk?->nama;
        } elseif ($user->role === Role::OP_KECAMATAN) {
            $filterKecamatan = $user->wilayah?->nama;
            // ← BARU: ambil nama-nama kelurahan di kecamatan ini
            $allowedKelurahanNames = Wilayah::where('level', 'KELURAHAN')
                ->where('id_induk', $user->id_wilayah)
                ->pluck('nama')
                ->toArray();
        }
        // SKPD, Bappeda, Admin: keduanya null → tampil semua batas wilayah

        // Detail URL template (hanya untuk list; saat ini tidak dipakai karena list dihapus)
        $detailUrlTemplate = null;
        if ($user->role === Role::OP_KELURAHAN) {
            $detailUrlTemplate = url('/operator/kelurahan/usulan/__ID__');
        } elseif ($user->role === Role::OP_KECAMATAN) {
            $detailUrlTemplate = url('/operator/kecamatan/usulan/__ID__');
        }

        return view('operator.peta-usulan', [
            'kategoris'         => $kategoris,
            'kelurahans'        => $kelurahans,
            'role'              => $user->role->value,
            'tahunAktif'        => $tahunAktif,
            'tahunTersedia'     => $tahunTersedia,
            'urlGeoKampung'     => $urlGeoKampung,
            'urlGeoKelurahan'   => $urlGeoKelurahan,
            'urlGeoKecamatan'   => $urlGeoKecamatan,
            'filterKelurahan'   => $filterKelurahan,
            'filterKecamatan'   => $filterKecamatan,
            'allowedKelurahanNames' => $allowedKelurahanNames,
            'detailUrlTemplate' => $detailUrlTemplate,
        ]);
    }

    public function api(Request $request)
    {
        $user = auth()->user();

        $query = Usulan::query()
            ->where('usulan.tenant_id', $user->tenant_id)
            ->select(
                'usulan.id',
                'usulan.kode_ayo',
                'usulan.nama_item_snapshot',
                'usulan.status',
                'usulan.permasalahan',
                'usulan.id_wilayah',
                'usulan.id_kategori_item',
                'usulan.tahun_siklus',
                'usulan.sla_deadline'
            )
            ->selectRaw('ST_X(COALESCE(usulan.lokasi_pekerjaan, usulan.lokasi_pelapor)::geometry) as lng')
            ->selectRaw('ST_Y(COALESCE(usulan.lokasi_pekerjaan, usulan.lokasi_pelapor)::geometry) as lat')
            ->where(function ($q) {
                $q->whereNotNull('usulan.lokasi_pekerjaan')
                  ->orWhereNotNull('usulan.lokasi_pelapor');
            })
            ->with([
                'wilayah:id,nama,id_induk',
                'wilayah.induk:id,nama',
                'kategoriItem:id,nama_kategori',
            ]);

        if ($user->role === Role::OP_KELURAHAN) {
            $query->where('usulan.id_wilayah', $user->id_wilayah);

        } elseif ($user->role === Role::OP_KECAMATAN) {
            $kelurahanIds = Wilayah::where('level', 'KELURAHAN')
                ->where('id_induk', $user->id_wilayah)
                ->pluck('id')
                ->toArray();
            // ✅ Include kecamatan itu sendiri (untuk usulan inisiatif kecamatan)
            $allowedIds = array_merge($kelurahanIds, [$user->id_wilayah]);
            $query->whereIn('usulan.id_wilayah', $allowedIds);

        } elseif ($user->role === Role::OP_SKPD) {
            $query->whereHas('penerusanSkpd', function ($q) use ($user) {
                $q->where('id_skpd', $user->id_skpd);
            })
            ->with(['penerusanSkpd' => function ($q) use ($user) {
                $q->where('id_skpd', $user->id_skpd)
                  ->select('id', 'id_usulan', 'id_skpd', 'status_tanggapan', 'sla_deadline', 'tanggal_terus')
                  ->orderByDesc('id');
            }]);

        } elseif ($user->role === Role::BAPPEDA && !$user->isKoordinatorBappeda()) {
            $allowed = $user->kelurahanDiampu->pluck('id')->toArray();
            $query->whereIn('usulan.id_wilayah', $allowed);
        }

        $tahun = $request->filled('tahun') ? (int) $request->tahun : tahun_siklus_aktif();
        $query->where('usulan.tahun_siklus', $tahun);

        if ($request->filled('status')) {
            $query->where('usulan.status', $request->status);
        } else {
            // Jika tidak ada filter status spesifik, sembunyikan usulan mati secara default
            $query->whereNotIn('usulan.status', [
                'DITOLAK_KELURAHAN', 
                'DITOLAK_KECAMATAN', 
                'DITOLAK_SKPD', 
                'DIKEMBALIKAN_KE_WARGA'
            ]);
        }

        if ($request->filled('status_tanggapan') && $user->role === Role::OP_SKPD) {
            $query->whereHas('penerusanSkpd', function ($q) use ($user, $request) {
                $q->where('id_skpd', $user->id_skpd)
                  ->where('status_tanggapan', $request->status_tanggapan);
            });
        }

        if ($request->filled('kategori') && is_array($request->kategori)) {
            $query->whereIn('usulan.id_kategori_item', $request->kategori);
        }

        if ($request->filled('kelurahan') && $user->role === Role::OP_KECAMATAN) {
            $query->where('usulan.id_wilayah', $request->kelurahan);
        }

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('usulan.kode_ayo', 'ilike', '%' . $q . '%')
                    ->orWhere('usulan.nama_item_snapshot', 'ilike', '%' . $q . '%')
                    ->orWhere('usulan.permasalahan', 'ilike', '%' . $q . '%');
            });
        }

        return response()->json($query->limit(1000)->get());
    }

    public function iframe()
    {
        return view('operator.peta-iframe');
    }
}