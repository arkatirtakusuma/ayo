<?php

namespace App\Http\Controllers;

use App\Models\Usulan;
use App\Models\RekapKota;
use App\Models\KategoriItem;
use App\Models\KonsepKelurahan;
use App\Models\EvaluasiRelevansi;
use App\Models\VisiMisi;
use App\Models\PenerusanSkpd;
use App\Models\User;
use App\Models\Skpd;
use App\Models\Notifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DashboardEksekutifController extends Controller
{
    public function ringkasan()
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();
        
        $totalUsulan = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->count();
        $totalAnggaran = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)'));

        $statusSelesai = ['SELESAI', 'MASUK_REKAP_KOTA'];
        $totalSelesai = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->whereIn('status', $statusSelesai)->count();
        $tepatWaktu = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->whereIn('status', $statusSelesai)->whereNotNull('sla_deadline')->whereColumn('updated_at', '<=', 'sla_deadline')->count();
        $kepatuhanSla = $totalSelesai > 0 ? round(($tepatWaktu / $totalSelesai) * 100) : 0;

        $rekapKota = RekapKota::whereHas('usulan', fn($q) => $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif))->count();

        $topIsu = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->select('nama_item_snapshot', DB::raw('count(*) as total'))->whereNotNull('nama_item_snapshot')->groupBy('nama_item_snapshot')->orderByDesc('total')->take(5)->get();

        // Visi/Misi Alignment
        $usulans = Usulan::with('kategoriItem.visiMisi')->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->get();
        $visiCounter = [];
        foreach ($usulans as $u) {
            $rootPrimer = $u->kategoriItem?->visiMisi?->rootVisi();
            if ($rootPrimer) { $visiCounter[$rootPrimer->nama] = ($visiCounter[$rootPrimer->nama] ?? 0) + 1; }
        }
        $visiMisiStats = collect($visiCounter)->map(fn($total, $nama) => (object)['visi' => $nama, 'total' => $total])->sortByDesc('total')->take(3)->values();

        return view('operator.eksekutif.ringkasan', compact('tahunAktif', 'totalUsulan', 'totalAnggaran', 'kepatuhanSla', 'rekapKota', 'topIsu', 'visiMisiStats'));
    }

    public function peta()
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();
        $tahunTersedia = Usulan::where('tenant_id', $tenantId)->distinct()->orderByDesc('tahun_siklus')->pluck('tahun_siklus');
        if (!$tahunTersedia->contains($tahunAktif)) { $tahunTersedia->push($tahunAktif); }
        $kecamatans = \App\Models\Wilayah::where('tenant_id', $tenantId)->where('level', 'KECAMATAN')->orderBy('nama')->get();
        $kelurahans = \App\Models\Wilayah::where('tenant_id', $tenantId)->where('level', 'KELURAHAN')->orderBy('nama')->get();
        $kategoris = \App\Models\KategoriItem::where('tenant_id', $tenantId)->where('aktif', true)->orderBy('nama_kategori')->get();
        return view('operator.eksekutif.peta', compact('tahunAktif', 'tahunTersedia', 'kecamatans', 'kelurahans', 'kategoris'));
    }

    public function sla()
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();
        $statusAkhir = [\App\Enums\StatusUsulan::SELESAI->value, \App\Enums\StatusUsulan::MASUK_REKAP_KOTA->value, \App\Enums\StatusUsulan::DITOLAK_KELURAHAN->value, \App\Enums\StatusUsulan::DITOLAK_KECAMATAN->value, \App\Enums\StatusUsulan::DITOLAK_SKPD->value, \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_WARGA->value, \App\Enums\StatusUsulan::DIARSIPKAN->value];

        $overdueQuery = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->whereNotNull('sla_deadline')->where('sla_deadline', '<', now())->whereNotIn('status', $statusAkhir)->with(['wilayah.induk', 'kategoriItem']);
        $totalOverdue = (clone $overdueQuery)->count();
        $overdue = $overdueQuery->orderBy('sla_deadline', 'asc')->paginate(10, ['*'], 'page_overdue');
        $hampirOverdue = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->whereNotNull('sla_deadline')->whereBetween('sla_deadline', [now(), now()->addDays(3)])->whereNotIn('status', $statusAkhir)->count();
        $onTrack = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->whereNotNull('sla_deadline')->where('sla_deadline', '>', now()->addDays(3))->whereNotIn('status', $statusAkhir)->count();

        $skpdSlow = PenerusanSkpd::whereHas('usulan', fn($q) => $q->where('tenant_id', $tenantId))->where('status_tanggapan', \App\Enums\StatusTanggapan::MENUNGGU->value)->whereNotNull('sla_deadline')->where('sla_deadline', '<', now())->with('skpd')->get()
            ->groupBy('id_skpd')->map(fn($items) => (object)['id' => $items->first()->id_skpd, 'skpd' => $items->first()->skpd, 'total' => $items->count()])->sortByDesc('total')->values();

        return view('operator.eksekutif.sla', compact('tahunAktif', 'totalOverdue', 'hampirOverdue', 'onTrack', 'overdue', 'skpdSlow'));
    }

    public function nudge(Request $request, $id_skpd)
    {
        if (!in_array(auth()->user()->role, [\App\Enums\Role::EKSEKUTIF, \App\Enums\Role::BAPPEDA, \App\Enums\Role::ADMIN])) { abort(403); }
        $skpd = Skpd::where('tenant_id', auth()->user()->tenant_id)->findOrFail($id_skpd);
        $operators = User::where('role', \App\Enums\Role::OP_SKPD->value)->where('id_skpd', $skpd->id)->where('aktif', true)->get();
        foreach ($operators as $op) {
            Notifikasi::create([
                'tenant_id' => auth()->user()->tenant_id, 'id_user' => $op->id, 'id_usulan' => null, 'jenis' => 'SLA_HAMPIR_HABIS',
                'pesan' => 'PERINGATAN: Terdapat usulan yang melewati batas waktu (SLA). Mohon segera ditindaklanjuti.',
                'url' => route('operator.skpd.antrean'), 'kanal' => 'IN_APP', 'terkirim_pada' => now(),
            ]);
        }
        return back()->with('sukses', 'Peringatan berhasil dikirim ke Operator ' . $skpd->nama);
    }

    public function analisis()
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();

        // === 1. STATISTIK RELEVANSI (Form 1 vs Form 2) ===
        $relevansiQuery = EvaluasiRelevansi::whereHas('konsepKelurahan', fn($q) => $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif));
        
        $totalDievaluasi = (clone $relevansiQuery)->count();
        $avgSkor = $totalDievaluasi > 0 ? round((clone $relevansiQuery)->avg('skor_relevansi'), 1) : 0;
        
        $kategoriCount = (clone $relevansiQuery)->select('kategori', DB::raw('count(*) as total'))->groupBy('kategori')->pluck('total', 'kategori');
        
        $sangatRelevan = $kategoriCount['SANGAT_RELEVAN'] ?? 0;
        $cukup = $kategoriCount['CUKUP'] ?? 0;
        $kurang = $kategoriCount['KURANG'] ?? 0;

        $persenSangat = $totalDievaluasi > 0 ? round(($sangatRelevan / $totalDievaluasi) * 100) : 0;
        $persenCukup = $totalDievaluasi > 0 ? round(($cukup / $totalDievaluasi) * 100) : 0;
        $persenKurang = $totalDievaluasi > 0 ? round(($kurang / $totalDievaluasi) * 100) : 0;

        // === 2. DETAIL PER KELURAHAN ===
        $perKelurahan = KonsepKelurahan::with(['wilayah.induk'])->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->get()
            ->map(function($k) {
                $eval = EvaluasiRelevansi::where('id_konsep_kelurahan', $k->id);
                $count = $eval->count();
                $avg = $count > 0 ? round($eval->avg('skor_relevansi'), 1) : null;
                $kategori = 'BELUM';
                if ($avg !== null) {
                    if ($avg >= 80) $kategori = 'SANGAT_RELEVAN';
                    elseif ($avg >= 50) $kategori = 'CUKUP';
                    else $kategori = 'KURANG';
                }
                return (object)[
                    'kelurahan' => $k->wilayah->nama ?? '-',
                    'kecamatan' => $k->wilayah->induk->nama ?? '-',
                    'total_dievaluasi' => $count,
                    'avg_skor' => $avg,
                    'kategori' => $kategori,
                ];
            })->filter(fn($item) => $item->total_dievaluasi > 0)->sortByDesc('avg_skor')->values();

        // === 3. PENERJEMAHAN ASPIRASI AI (BERDASARKAN ai_misi_id) ===
        $totalUsulanAll = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->count();
        
        // Ambil semua Misi beserta jumlah usulan yang sudah diterjemahkan oleh AI
        $misiStats = VisiMisi::where('tenant_id', $tenantId)
            ->where('level', 'MISI')
            ->where('tahun_mulai', '<=', $tahunAktif)
            ->where('tahun_akhir', '>=', $tahunAktif)
            ->withCount(['aiUsulans' => function($q) use ($tenantId, $tahunAktif) {
                // Relasi: Misi memiliki banyak Usulan (via kolom ai_misi_id)
                $q->where('tenant_id', $tenantId)
                  ->where('tahun_siklus', $tahunAktif);
            }])
            ->get()
            ->map(function($misi) use ($totalUsulanAll) {
                $misi->total_usulan_ai = $misi->ai_usulans_count;
                $misi->persen_ai = $totalUsulanAll > 0 
                    ? round(($misi->total_usulan_ai / $totalUsulanAll) * 100, 1) 
                    : 0;
                return $misi;
            })
            ->sortByDesc('total_usulan_ai');

        // Hitung berapa usulan yang belum terpetakan (ai_misi_id = NULL)
        $usulanBelumTerpetakan = Usulan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif)
            ->whereNull('ai_misi_id')
            ->count();

        $persenBelumTerpetakan = $totalUsulanAll > 0 
            ? round(($usulanBelumTerpetakan / $totalUsulanAll) * 100, 1) 
            : 0;

        return view('operator.eksekutif.analisis', compact(
            'tahunAktif', 'totalDievaluasi', 'avgSkor', 
            'sangatRelevan', 'cukup', 'kurang',
            'persenSangat', 'persenCukup', 'persenKurang',
            'perKelurahan', 'misiStats', 'totalUsulanAll',
            'usulanBelumTerpetakan', 'persenBelumTerpetakan'
        ));
    }

    public function semuaIsu()
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();
        $totalUsulan = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->count();
        $semuaIsu = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->select('nama_item_snapshot', DB::raw('count(*) as total'))->whereNotNull('nama_item_snapshot')->groupBy('nama_item_snapshot')->orderByDesc('total')->paginate(25);
        return view('operator.eksekutif.semua-isu', compact('semuaIsu', 'tahunAktif', 'totalUsulan'));
    }

    public function detailIsu($namaIsu)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();
        $namaIsu = urldecode($namaIsu);
        $queryIsu = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->where('nama_item_snapshot', $namaIsu);
        $totalIsu = $queryIsu->count();
        $sebaranWilayah = $queryIsu->select('id_wilayah', DB::raw('count(*) as total'))->with(['wilayah', 'wilayah.induk'])->groupBy('id_wilayah')->orderByDesc('total')->get()
            ->map(function($item) use ($totalIsu) { $item->persen = $totalIsu > 0 ? round(($item->total / $totalIsu) * 100, 1) : 0; return $item; });
        return view('operator.eksekutif.detail-isu', compact('namaIsu', 'tahunAktif', 'totalIsu', 'sebaranWilayah'));
    }

    public function perbandinganPeriode()
    {
        $tenantId = auth()->user()->tenant_id;
        $periodes = VisiMisi::where('tenant_id', $tenantId)->select('tahun_mulai', 'tahun_akhir')->distinct()->orderByDesc('tahun_mulai')->take(2)->get()->sortBy('tahun_mulai')->values();
        if ($periodes->count() < 2) { return view('operator.eksekutif.perbandingan-periode', [ 'periodes' => $periodes, 'isEmpty' => true ]); }

        $periodeLama = $periodes[0];
        $periodeBaru = $periodes[1];

        $data = [];
        foreach ([$periodeLama, $periodeBaru] as $p) {
            $totUsulan = Usulan::where('tenant_id', $tenantId)->whereBetween('tahun_siklus', [$p->tahun_mulai, $p->tahun_akhir])->count();
            $usulans = Usulan::with('kategoriItem.visiMisi')->where('tenant_id', $tenantId)->whereBetween('tahun_siklus', [$p->tahun_mulai, $p->tahun_akhir])->get();
            $visiCounter = [];
            foreach ($usulans as $u) {
                $rootPrimer = $u->kategoriItem?->visiMisi?->rootVisi();
                if ($rootPrimer) { $visiCounter[$rootPrimer->nama] = ($visiCounter[$rootPrimer->nama] ?? 0) + 1; }
            }
            $visiStats = collect($visiCounter)->map(fn($total, $nama) => [ 'visi' => $nama, 'total' => $total, 'persen' => $totUsulan > 0 ? round(($total / $totUsulan) * 100, 1) : 0 ])->sortByDesc('total')->values();
            $data[$p->tahun_mulai] = [ 'label' => "{$p->tahun_mulai}-{$p->tahun_akhir}", 'total_usulan' => $totUsulan, 'visi_stats' => $visiStats ];
        }

        $insightAi = null;
        try {
            $prompt = "Buat analisis singkat 2-3 kalimat berdasarkan data tren usulan warga berikut:\n";
            $prompt .= "Periode {$data[$periodeLama->tahun_mulai]['label']}: " . $data[$periodeLama->tahun_mulai]['visi_stats']->map(fn($v) => "{$v['visi']} ({$v['persen']}%)")->implode(', ') . ".\n";
            $prompt .= "Periode {$data[$periodeBaru->tahun_mulai]['label']}: " . $data[$periodeBaru->tahun_mulai]['visi_stats']->map(fn($v) => "{$v['visi']} ({$v['persen']}%)")->implode(', ') . ".\n";
            $prompt .= "Analisis pergeseran tren dan berikan kesimpulan untuk Kepala Daerah.";
            $insightAi = app(\App\Services\AiMatchingService::class)->generateInsight($prompt);
            if (is_string($insightAi) && (trim($insightAi) === '' || str_contains($insightAi, 'Gagal menganalisis'))) { $insightAi = null; }
        } catch (\Throwable $e) { \Log::warning('Gagal generate insight: ' . $e->getMessage()); $insightAi = null; }

        return view('operator.eksekutif.perbandingan-periode', compact('periodes', 'data', 'periodeLama', 'periodeBaru', 'insightAi') + ['isEmpty' => false]);
    }
}