<?php

namespace App\Http\Controllers;

use App\Models\KonfigurasiSiklus;
use App\Models\PertanyaanProgres;
use App\Models\Usulan;
use App\Services\NotifikasiService;
use App\Services\SlaService;
use Illuminate\Http\Request;

class CekStatusController extends Controller
{
    public function __construct(
        private SlaService $sla,
        private NotifikasiService $notif,
    ) {}

    public function form()
    {
        $kecamatans = \App\Models\Wilayah::where('level', 'KECAMATAN')->orderBy('nama')->get();
        $kelurahans = \App\Models\Wilayah::where('level', 'KELURAHAN')->get(['id', 'nama', 'id_induk']);
        $kategoris = \App\Models\KategoriItem::where('aktif', true)->orderBy('nama_kategori')->get();
        
        $tahunTersedia = \App\Models\Usulan::select('tahun_siklus')->distinct()->orderByDesc('tahun_siklus')->pluck('tahun_siklus');
        $tahunAktif = tahun_siklus_aktif();

        return view('warga.cek-status.form', compact('kecamatans', 'kelurahans', 'kategoris', 'tahunTersedia', 'tahunAktif'));
    }

    public function apiUsulan(Request $request)
    {
        $query = \App\Models\Usulan::query()
            ->select('id', 'kode_ayo', 'nama_item_snapshot', 'permasalahan', 'status', 'created_at', 'id_wilayah', 'id_kategori_item', 'tahun_siklus', 'id_warga')
            ->with([
                'wilayah:id,nama,id_induk', 
                'wilayah.induk:id,nama', 
                'kategoriItem:id,nama_kategori',
                'warga:id,name',
                'rekapKota' // ✅ TAMBAHKAN INI AGAR DATA REKAP TERKIRIM KE JS
            ])
            ->orderByDesc('created_at');

        if ($request->filled('tahun')) $query->where('tahun_siklus', $request->tahun);
        if ($request->filled('kecamatan')) $query->whereHas('wilayah', fn($q) => $q->where('id_induk', $request->kecamatan));
        if ($request->filled('kelurahan')) $query->where('id_wilayah', $request->kelurahan);
        if ($request->filled('kategori')) $query->where('id_kategori_item', $request->kategori);
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function($sub) use ($q) {
                $sub->where('kode_ayo', 'ilike', "%{$q}%")
                    ->orWhere('nama_item_snapshot', 'ilike', "%{$q}%");
            });
        }

        $usulan = $query->paginate(10);

        return response()->json($usulan);
    }

    public function cari(Request $request)
    {
        $request->validate([
            'kode' => ['required', 'string'],
        ]);

        $kode = strtoupper(trim($request->input('kode')));

        $usulan = Usulan::where('kode_ayo', $kode)
            ->orWhere('kode_unik_warga', $kode)
            ->first();

        if (! $usulan) {
            return back()
                ->withErrors(['kode' => 'Kode tidak ditemukan. Periksa kembali atau hubungi ' . label_kelurahan_lower() . '.'])
                ->withInput();
        }

        return redirect()->route('cek-status.detail', ['kode' => $usulan->kode_ayo]);
    }

    public function detail(string $kode)
    {
        $kode = strtoupper(trim($kode));

        // Eager load relasi rekapKota agar status helper bekerja
        $usulan = Usulan::with('rekapKota')
            ->where('kode_ayo', $kode)
            ->orWhere('kode_unik_warga', $kode)
            ->first();

        if (! $usulan) {
            return redirect()->route('cek-status.form')
                ->withErrors(['kode' => 'Kode tidak ditemukan.']);
        }

        $sisaWaktu = $this->sla->sisaWaktu($usulan->sla_deadline);
        $riwayat = $usulan->riwayatStatus()->orderBy('waktu')->get();
        $pertanyaan = $usulan->pertanyaanProgres()->orderByDesc('diajukan_pada')->get();

        $konfigurasi = KonfigurasiSiklus::where('tahun_siklus', $usulan->tahun_siklus)->first();
        $periodeBuka = false;
        if ($konfigurasi) {
            $sekarang = now()->startOfDay();
            if ($sekarang->gte($konfigurasi->window_mulai) && $sekarang->lte($konfigurasi->window_akhir)) {
                $periodeBuka = true;
            }
        }

        $user = auth()->user();
        $bolehTanya = $user && $usulan->id_warga === $user->id && $periodeBuka;

        return view('warga.cek-status.detail', [
            'usulan' => $usulan,
            'sisaWaktu' => $sisaWaktu,
            'riwayat' => $riwayat,
            'pertanyaan' => $pertanyaan,
            'bolehTanya' => $bolehTanya,
            'periodeBuka' => $periodeBuka,
            'sudahLogin' => (bool) $user,
        ]);
    }

    public function tanya(Request $request, string $kode)
    {
        $kode = strtoupper(trim($kode));

        $usulan = Usulan::where('kode_ayo', $kode)
            ->orWhere('kode_unik_warga', $kode)
            ->first();

        if (! $usulan) {
            return redirect()->route('cek-status.form')
                ->withErrors(['kode' => 'Kode tidak ditemukan.']);
        }

        $konfigurasi = KonfigurasiSiklus::where('tahun_siklus', $usulan->tahun_siklus)->first();
        $periodeBuka = false;
        if ($konfigurasi) {
            $sekarang = now()->startOfDay();
            if ($sekarang->gte($konfigurasi->window_mulai) && $sekarang->lte($konfigurasi->window_akhir)) {
                $periodeBuka = true;
            }
        }

        if (! $periodeBuka) {
            return back()->withErrors([
                'pertanyaan' => 'Masa konsultasi untuk siklus perencanaan tahun ' . $usulan->tahun_siklus . ' telah ditutup.',
            ]);
        }

        // SANITASI HTML dari Quill — allowlist tag aman, cegah XSS
        $pertanyaanClean = trim(strip_tags(
            (string) $request->input('pertanyaan', ''),
            '<p><br><strong><b><em><i><u><s><ul><ol><li><blockquote>'
        ));

        if (mb_strlen(strip_tags($pertanyaanClean)) < 5) {
            return back()
                ->withErrors(['pertanyaan' => 'Pertanyaan minimal 5 karakter.'])
                ->withInput();
        }

        $request->merge(['pertanyaan' => $pertanyaanClean]);

        $user = auth()->user();

        if ($user && $usulan->id_warga === $user->id) {
            $validated = $request->validate(['pertanyaan' => 'required|string|min:5']);
            $idUser = $user->id;
            $nama = null;
            $noHp = null;
        } else {
            $validated = $request->validate([
                'pertanyaan' => 'required|string|min:5',
                'nama_penanya' => 'required|string|max:100',
                'no_hp_penanya' => 'required|string|max:20',
            ]);
            $idUser = null;
            $nama = $validated['nama_penanya'];
            $noHp = $validated['no_hp_penanya'];
        }

        PertanyaanProgres::create([
            'id_usulan' => $usulan->id,
            'id_user' => $idUser,
            'nama_penanya' => $nama,
            'no_hp_penanya' => $noHp,
            'pertanyaan' => $validated['pertanyaan'],
            'diajukan_pada' => now(),
        ]);

        try {
            $preview = \Illuminate\Support\Str::limit(strip_tags($pertanyaanClean), 50);

            $operatorKelurahan = \App\Models\User::where('role', \App\Enums\Role::OP_KELURAHAN)
                ->where('id_wilayah', $usulan->id_wilayah)
                ->where('aktif', true)
                ->get();

            foreach ($operatorKelurahan as $op) {
                \App\Models\Notifikasi::create([
                    'id_user' => $op->id,
                    'id_usulan' => $usulan->id,
                    'jenis' => 'PERTANYAAN_PROGRES',
                    'pesan' => "Warga bertanya mengenai usulan {$usulan->kode_ayo}: \"{$preview}\"",
                    'url' => route('operator.kelurahan.detail', $usulan->id),
                    'kanal' => 'IN_APP',
                    'terkirim_pada' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            \Log::warning('Gagal kirim notifikasi pertanyaan', ['error' => $e->getMessage()]);
        }

        return back()->with('sukses', 'Pertanyaan Anda telah dikirim ke petugas.');
    }

    public function jadwal()
    {
        $tahun = tahun_siklus_aktif();
        $konfigurasi = \App\Models\KonfigurasiSiklus::where('tahun_siklus', $tahun)->first();

        return view('warga.cek-status.jadwal', compact('konfigurasi', 'tahun'));
    }
}