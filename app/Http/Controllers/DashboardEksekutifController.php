<?php

namespace App\Http\Controllers;

use App\Models\Usulan;
use App\Models\RekapKota;
use App\Models\KategoriItem;
use App\Models\KonsepKelurahan;
use App\Models\KonsepKampung;
use App\Models\EvaluasiRelevansi;
use App\Models\VisiMisi;
use App\Models\PenerusanSkpd;
use App\Models\User;
use App\Models\Skpd;
use App\Models\Notifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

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

        // 2. Top Isu
        $topIsu = Usulan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif)
            ->select('nama_item_snapshot', DB::raw('count(*) as total'))
            ->whereNotNull('nama_item_snapshot')
            ->groupBy('nama_item_snapshot')
            ->orderByDesc('total')
            ->take(5)
            ->get();

        $topIsuFirst = $topIsu->first();
        $topIsuName = $topIsuFirst ? $topIsuFirst->nama_item_snapshot : 'berbagai isu';
        $topIsuPercent = ($topIsuFirst && $totalUsulan > 0) ? round(($topIsuFirst->total / $totalUsulan) * 100, 1) : 0;

        // 3. Data Misi untuk AI Summary
        $misiTeratas = VisiMisi::where('tenant_id', $tenantId)
            ->where('level', 'MISI')
            ->withCount(['aiUsulans' => fn($q) => $q->where('tahun_siklus', $tahunAktif)])
            ->orderByDesc('ai_usulans_count')
            ->first();
        
        $misiTeratasNama = $misiTeratas ? $misiTeratas->nama : 'Belum terpetakan';
        $misiTeratasPersen = ($misiTeratas && $totalUsulan > 0) ? round(($misiTeratas->ai_usulans_count / $totalUsulan) * 100, 1) : 0;
        $usulanYatim = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->whereNull('ai_sasaran_id')->count();

        // 4. GENERATE AI SUMMARY (Cached)
        $cacheKey = "exec_summary_v3_{$tenantId}_{$tahunAktif}";
        $aiSummary = Cache::remember($cacheKey, 3600, function () use ($totalUsulan, $topIsuName, $topIsuPercent, $misiTeratasNama, $misiTeratasPersen, $usulanYatim) {
            try {
                $prompt = "Anda adalah analis perencanaan pembangunan daerah. Tuliskan narasi eksekutif (maksimal 4 kalimat, bahasa Indonesia formal, tanpa sapaan) untuk Kepala Daerah berdasarkan data berikut:\n\n";
                $prompt .= "- Total Usulan Warga: {$totalUsulan} usulan.\n";
                $prompt .= "- Isu Pembangunan Paling Dominan: {$topIsuName} ({$topIsuPercent}% dari total).\n";
                $prompt .= "- Misi RPJMD yang Paling Banyak Menyerap Usulan: {$misiTeratasNama} ({$misiTeratasPersen}%).\n";
                $prompt .= "- Usulan yang Tidak Terpetakan ke Misi: {$usulanYatim} usulan.\n\n";
                $prompt .= "ATURAN PENULISAN:\n";
                $prompt .= "1. Kalimat 1: Sebutkan isu dominan warga dan kaitkan dengan Misi yang menyerapnya.\n";
                $prompt .= "2. Kalimat 2: Soroti jumlah usulan yang belum terpetakan. Apakah ini pertanda aspirasi liar atau perlunya evaluasi RPJMD?\n";
                $prompt .= "3. Kalimat 3-4: Berikan 1 rekomendasi kebijakan strategis (misal: koordinasi lintas OPD, sinkronisasi program).\n";

                $res = app(\App\Services\AiMatchingService::class)->generateInsight($prompt);
                if (empty(trim($res))) {
                    return "Data sistem menunjukkan isu {$topIsuName} mendominasi dengan {$topIsuPercent}%. Sebanyak {$usulanYatim} usulan warga belum terpetakan ke dalam Misi RPJMD, sehingga diperlukan evaluasi keterkaitan program lintas sektor untuk memastikan seluruh aspirasi terakomodasi.";
                }
                return trim($res);
            } catch (\Throwable $e) {
                return "Data sistem menunjukkan isu {$topIsuName} mendominasi dengan {$topIsuPercent}%. Sebanyak {$usulanYatim} usulan warga belum terpetakan ke dalam Misi RPJMD, sehingga diperlukan evaluasi keterkaitan program lintas sektor untuk memastikan seluruh aspirasi terakomodasi.";
            }
        });

        $visiMisiStats = VisiMisi::where('tenant_id', $tenantId)
            ->where('level', 'MISI')
            ->withCount(['aiUsulans' => fn($q) => $q->where('tahun_siklus', $tahunAktif)])
            ->get()
            ->map(fn($m) => (object)['visi' => $m->nama, 'total' => $m->ai_usulans_count])
            ->sortByDesc('total')->take(3)->values();

        $kodeTenant = strtolower(app()->bound('tenant') ? app('tenant')->kode_tenant : 'yog');
        $urlGeoKelurahan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kelurahan.geojson']);
        $urlGeoKecamatan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kecamatan.geojson']);

        return view('operator.eksekutif.ringkasan', compact(
            'tahunAktif', 'totalUsulan', 'totalAnggaran', 'kepatuhanSla', 'rekapKota', 
            'topIsu', 'visiMisiStats', 'aiSummary', 'topIsuName', 'topIsuPercent', 
            'urlGeoKelurahan', 'urlGeoKecamatan'
        ));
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

        $kodeTenant = strtolower(app()->bound('tenant') ? app('tenant')->kode_tenant : 'yog');
        $urlGeoKelurahan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kelurahan.geojson']);
        $urlGeoKecamatan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kecamatan.geojson']);

        return view('operator.eksekutif.peta', compact('tahunAktif', 'tahunTersedia', 'kecamatans', 'kelurahans', 'kategoris', 'urlGeoKelurahan', 'urlGeoKecamatan'));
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

        // ==========================================
        // BAGIAN 1: EVALUASI RELEVANSI (Form 1 vs Form 2)
        // ==========================================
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

        // ==========================================
        // BAGIAN 2: LEADERBOARD KUALITAS PERENCANAAN
        // ==========================================
        $kualitas = KonsepKelurahan::with(['wilayah.induk', 'kampung', 'evaluasiRelevansi'])
            ->where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif)
            ->get()
            ->map(function($konsep) {
                $avgRelevansi = $konsep->evaluasiRelevansi->avg('skor_relevansi') ?? 0;
                
                $skorTeks = 0;
                if (!empty(strip_tags($konsep->tema_utama ?? ''))) $skorTeks += 50;
                if (!empty(strip_tags($konsep->lokasi_prioritas_utama ?? ''))) $skorTeks += 50;

                $jmlKampung = $konsep->kampung->count();
                $skorKampung = min(100, ($jmlKampung / 5) * 100);

                // Bobot: 50% Relevansi AI, 25% Teks, 25% Kampung
                $skorAkhir = ($avgRelevansi * 0.5) + ($skorTeks * 0.25) + ($skorKampung * 0.25);

                return (object)[
                    'id' => $konsep->id,
                    'kelurahan' => $konsep->wilayah->nama ?? '-',
                    'kecamatan' => $konsep->wilayah->induk->nama ?? '-',
                    'skor_relevansi' => round($avgRelevansi, 1),
                    'skor_teks' => $skorTeks,
                    'jml_kampung' => $jmlKampung,
                    'skor_akhir' => round($skorAkhir, 1),
                ];
            })
            ->sortByDesc('skor_akhir')
            ->values();

        // ==========================================
        // BAGIAN 3: PENERJEMAHAN SASARAN (AI)
        // ==========================================
        $totalUsulanAll = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->count();
        
        $sasaranStats = VisiMisi::where('tenant_id', $tenantId)
            ->where('level', 'SASARAN') // <-- Menggunakan SASARAN
            ->where('tahun_mulai', '<=', $tahunAktif)
            ->where('tahun_akhir', '>=', $tahunAktif)
            ->withCount(['aiUsulans' => function($q) use ($tenantId, $tahunAktif) {
                $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif);
            }])
            ->get()
            ->map(function($sasaran) use ($totalUsulanAll) {
                $sasaran->total_usulan_ai = $sasaran->ai_usulans_count;
                $sasaran->persen_ai = $totalUsulanAll > 0 ? round(($sasaran->total_usulan_ai / $totalUsulanAll) * 100, 1) : 0;
                return $sasaran;
            })
            ->sortByDesc('total_usulan_ai');

        $usulanBelumTerpetakan = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->whereNull('ai_sasaran_id')->count();
        $persenBelumTerpetakan = $totalUsulanAll > 0 ? round(($usulanBelumTerpetakan / $totalUsulanAll) * 100, 1) : 0;

        // ==========================================
        // BAGIAN 4: KUALITAS KONSEP KAMPUNG
        // ==========================================
        $kualitasKampung = KonsepKampung::whereHas('konsepKelurahan', function($q) use ($tenantId, $tahunAktif) {
                $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif);
            })
            ->whereNotNull('ai_dianalisis_pada')
            ->with('konsepKelurahan.wilayah')
            ->get()
            ->map(function($k) {
                return (object)[
                    'id' => $k->id,
                    'kampung' => $k->nama_kampung,
                    'kelurahan' => $k->konsepKelurahan->wilayah->nama ?? '-',
                    'skor_kualitas' => $k->ai_skor_kualitas,
                    'skor_keselarasan' => $k->ai_skor_keselarasan,
                    'catatan' => $k->ai_catatan,
                ];
            })
            ->sortBy('skor_kualitas')
            ->values();

        $rataKualitasKampung = $kualitasKampung->count() > 0 ? round($kualitasKampung->avg('skor_kualitas'), 1) : 0;
        $kampungAsalAsalan = $kualitasKampung->where('skor_kualitas', '<', 60)->count();

        // ==========================================
        // BAGIAN 5: WAKTU TERAKHIR DIPERBARUI
        // ==========================================
        $lastSasaran = Usulan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif)
            ->max('ai_dianalisis_pada');
            
        $lastKampung = KonsepKampung::whereHas('konsepKelurahan', function($q) use ($tenantId, $tahunAktif) {
                $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif);
            })->max('ai_dianalisis_pada');
            
        $lastRelevansi = EvaluasiRelevansi::whereHas('konsepKelurahan', function($q) use ($tenantId, $tahunAktif) {
                $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif);
            })->max('updated_at');

        $terakhirDiperbarui = collect([$lastSasaran, $lastKampung, $lastRelevansi])
            ->filter()
            ->map(fn($t) => \Carbon\Carbon::parse($t))
            ->max();

        return view('operator.eksekutif.analisis', compact(
            'tahunAktif', 'totalDievaluasi', 'avgSkor', 
            'sangatRelevan', 'cukup', 'kurang',
            'persenSangat', 'persenCukup', 'persenKurang',
            'kualitas', 
            'sasaranStats', 'totalUsulanAll',
            'usulanBelumTerpetakan', 'persenBelumTerpetakan',
            'kualitasKampung', 'rataKualitasKampung', 'kampungAsalAsalan',
            'terakhirDiperbarui'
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

    public function cascadingAlignment()
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();

        // 1. Ambil semua sasaran urut berdasarkan ID
        $sasarans = VisiMisi::where('tenant_id', $tenantId)
            ->where('level', 'SASARAN')
            ->where('tahun_mulai', '<=', $tahunAktif)
            ->where('tahun_akhir', '>=', $tahunAktif)
            ->withCount([
                'kelurahans' => fn($q) => $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif),
                'aiUsulans' => fn($q) => $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)
            ])
            ->orderBy('id')
            ->get();

        // 2. Transformasi data: Masking ID ke urutan 1,2,3...
        $chartData = $sasarans->values()->map(function($s, $index) {
            return (object)[
                'no_urut' => $index + 1,
                'id_asli' => $s->id,
                'nama' => $s->nama,
                'kelurahan' => $s->kelurahans_count,
                'usulan' => $s->ai_usulans_count ?? 0, // Pastikan 0 jika tidak ada
            ];
        });

        $unmappedKelurahan = KonsepKelurahan::with(['wilayah.induk'])
            ->where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif)
            ->whereNull('ai_sasaran_id')
            ->get();

        return view('operator.eksekutif.cascading-alignment', compact('chartData', 'unmappedKelurahan', 'tahunAktif'));
    }

    public function cascadingSasaran($sasaranId)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();
        
        $sasaran = VisiMisi::with(['parents.parent'])->where('tenant_id', $tenantId)->findOrFail($sasaranId);
        
        // 1. Hitung Total Keseluruhan untuk Header
        $totalKelurahanSasaran = KonsepKelurahan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif)
            ->where('ai_sasaran_id', $sasaranId)
            ->count();

        $totalUsulanSasaran = Usulan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif)
            ->where('ai_sasaran_id', $sasaranId)
            ->count();

        // 2. Ambil Data Kelurahan dengan Pagination & Sorting
        $kelurahans = KonsepKelurahan::with(['wilayah.induk'])
            ->where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif)
            ->where('ai_sasaran_id', $sasaranId)
            ->withCount([
                'kampung',
                'usulans as total_usulan_sasaran' => function($q) use ($sasaranId) {
                    $q->where('ai_sasaran_id', $sasaranId);
                }
            ])
            ->orderByDesc('total_usulan_sasaran') // Urutkan Usulan Terbanyak
            ->orderByDesc('ai_skor_sasaran')      // Jika Usulan sama, urutkan Skor AI tertinggi
            ->paginate(15); // Tampilkan 15 baris per halaman

        return view('operator.eksekutif.cascading-sasaran', compact('sasaran', 'kelurahans', 'totalUsulanSasaran', 'totalKelurahanSasaran'));
    }

    public function cascadingKelurahan($kelurahanId)
    {
        $tenantId = auth()->user()->tenant_id;
        $kelurahan = KonsepKelurahan::with(['wilayah.induk', 'kampung'])
            ->where('tenant_id', $tenantId)
            ->findOrFail($kelurahanId);

        return view('operator.eksekutif.cascading-kelurahan', compact('kelurahan'));
    }
}