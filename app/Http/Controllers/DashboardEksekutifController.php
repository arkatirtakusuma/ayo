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
        
        // 1. Definisikan Status per Kategori
        $statusKel = [
            \App\Enums\StatusUsulan::USULAN_BARU->value,
            \App\Enums\StatusUsulan::DIVERIFIKASI->value,
            \App\Enums\StatusUsulan::KEWENANGAN_KELURAHAN->value,
            \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_KELURAHAN->value,
            \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_WARGA->value,
            \App\Enums\StatusUsulan::DITOLAK_KELURAHAN->value,
        ];

        $statusKec = [
            \App\Enums\StatusUsulan::DITERUSKAN_KE_KECAMATAN->value,
            \App\Enums\StatusUsulan::KEWENANGAN_KECAMATAN->value,
            \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value,
            \App\Enums\StatusUsulan::DITOLAK_KECAMATAN->value,
        ];

        $statusSkpd = [
            \App\Enums\StatusUsulan::DITERUSKAN_KE_SKPD->value,
            \App\Enums\StatusUsulan::DITINDAKLANJUTI->value,
            \App\Enums\StatusUsulan::DITANGGAPI_BELUM_TINDAK->value,
            \App\Enums\StatusUsulan::MASUK_REKAP_KOTA->value,
            \App\Enums\StatusUsulan::SELESAI->value,
            \App\Enums\StatusUsulan::DITOLAK_SKPD->value,
            \App\Enums\StatusUsulan::LEWAT_SLA->value,
            \App\Enums\StatusUsulan::DIARSIPKAN->value,
        ];

        // 2. Rumus Estimasi (Demand) & Pagu (Approved)
        $rumusEstimasi = "(CASE WHEN COALESCE(estimasi_harga_warga, 0) > 0 THEN estimasi_harga_warga ELSE (COALESCE(volume_nilai,0) * ((COALESCE(harga_satuan_min_snapshot,0) + COALESCE(harga_satuan_max_snapshot,0)) / 2)) END)";
        $rumusPagu = "COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)";

        // 3. Hitung Total Keseluruhan
        $baseQuery = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif);
        
        $totalUsulan = (clone $baseQuery)->count();
        $totalEstimasiWarga = (clone $baseQuery)->sum(DB::raw($rumusEstimasi));
        $totalPaguDisetujui = (clone $baseQuery)->sum(DB::raw($rumusPagu));

        // 4. Hitung Breakdown Jumlah Usulan
        $countKel = (clone $baseQuery)->whereIn('status', $statusKel)->count();
        $countKec = (clone $baseQuery)->whereIn('status', $statusKec)->count();
        $countSkpd = (clone $baseQuery)->whereIn('status', $statusSkpd)->count();

        // 5. Hitung Breakdown Estimasi Warga (Rp)
        $estKel = (clone $baseQuery)->whereIn('status', $statusKel)->sum(DB::raw($rumusEstimasi));
        $estKec = (clone $baseQuery)->whereIn('status', $statusKec)->sum(DB::raw($rumusEstimasi));
        $estSkpd = (clone $baseQuery)->whereIn('status', $statusSkpd)->sum(DB::raw($rumusEstimasi));

        // 6. Hitung Breakdown Pagu Disetujui (Rp)
        $paguKel = (clone $baseQuery)->whereIn('status', $statusKel)->sum(DB::raw($rumusPagu));
        $paguKec = (clone $baseQuery)->whereIn('status', $statusKec)->sum(DB::raw($rumusPagu));
        $paguSkpd = (clone $baseQuery)->whereIn('status', $statusSkpd)->sum(DB::raw($rumusPagu));

        // 7. Hitung Persentase untuk Progress Bar
        $pctCountKel = $totalUsulan > 0 ? round(($countKel / $totalUsulan) * 100) : 0;
        $pctCountKec = $totalUsulan > 0 ? round(($countKec / $totalUsulan) * 100) : 0;
        $pctCountSkpd = $totalUsulan > 0 ? round(($countSkpd / $totalUsulan) * 100) : 0;
        // Pastikan total 100% (karena pembulatan)
        if (($pctCountKel + $pctCountKec + $pctCountSkpd) !== 100 && $totalUsulan > 0) {
            $pctCountSkpd = 100 - $pctCountKel - $pctCountKec;
        }

        $pctEstKel = $totalEstimasiWarga > 0 ? round(($estKel / $totalEstimasiWarga) * 100) : 0;
        $pctEstKec = $totalEstimasiWarga > 0 ? round(($estKec / $totalEstimasiWarga) * 100) : 0;
        $pctEstSkpd = $totalEstimasiWarga > 0 ? round(($estSkpd / $totalEstimasiWarga) * 100) : 0;
        if (($pctEstKel + $pctEstKec + $pctEstSkpd) !== 100 && $totalEstimasiWarga > 0) {
            $pctEstSkpd = 100 - $pctEstKel - $pctEstKec;
        }

        $pctPaguKel = $totalPaguDisetujui > 0 ? round(($paguKel / $totalPaguDisetujui) * 100) : 0;
        $pctPaguKec = $totalPaguDisetujui > 0 ? round(($paguKec / $totalPaguDisetujui) * 100) : 0;
        $pctPaguSkpd = $totalPaguDisetujui > 0 ? round(($paguSkpd / $totalPaguDisetujui) * 100) : 0;
        if (($pctPaguKel + $pctPaguKec + $pctPaguSkpd) !== 100 && $totalPaguDisetujui > 0) {
            $pctPaguSkpd = 100 - $pctPaguKel - $pctPaguKec;
        }
        
        // 2. Top Isu
        $topIsu = Usulan::where('tenant_id', $tenantId)
            ->where('tahun_siklus', $tahunAktif)
            ->select('nama_item_snapshot', DB::raw('count(*) as total'))
            ->whereNotNull('nama_item_snapshot')
            ->groupBy('nama_item_snapshot')
            ->orderByDesc('total')
            ->take(5)
            ->get();

        // Update compact() di bagian return view paling bawah
        return view('operator.eksekutif.ringkasan', compact(
            'tahunAktif', 'totalUsulan', 'totalEstimasiWarga', 'totalPaguDisetujui', 
            'countKel', 'countKec', 'countSkpd', 
            'estKel', 'estKec', 'estSkpd', 
            'paguKel', 'paguKec', 'paguSkpd',
            'pctCountKel', 'pctCountKec', 'pctCountSkpd',
            'pctEstKel', 'pctEstKec', 'pctEstSkpd',
            'pctPaguKel', 'pctPaguKec', 'pctPaguSkpd',
            'topIsu'
        ));
    }

    public function apiInsightGlobal()
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();

        // 1. Buat Fingerprint (Sidik Jari Data)
        // Mengecek kapan terakhir kali ada usulan atau konsep yang di-update
        $lastUsulanUpdate = \App\Models\Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->max('updated_at');
        $lastKonsepUpdate = \App\Models\KonsepKelurahan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->max('updated_at');
        
        $fingerprint = md5($lastUsulanUpdate . '|' . $lastKonsepUpdate . '|' . $tahunAktif);
        $cacheKey = "exec_summary_v7_{$tenantId}_{$tahunAktif}";
        $cachedData = Cache::get($cacheKey);

        // 2. Jika data di cache ada DAN fingerprint-nya sama, langsung kembalikan (0 detik)
        if ($cachedData && isset($cachedData['fingerprint']) && $cachedData['fingerprint'] === $fingerprint) {
            return response()->json(['status' => 'success', 'data' => $cachedData['paragraphs'], 'cached' => true]);
        }

        // 3. Jika tidak ada perubahan / cache kosong, kumpulkan data
        $totalUsulan = \App\Models\Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->count();
        $totalEstimasiWarga = \App\Models\Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->sum(DB::raw("(CASE WHEN COALESCE(estimasi_harga_warga, 0) > 0 THEN estimasi_harga_warga ELSE (COALESCE(volume_nilai,0) * ((COALESCE(harga_satuan_min_snapshot,0) + COALESCE(harga_satuan_max_snapshot,0)) / 2)) END)"));
        $totalPaguDisetujui = \App\Models\Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->sum(DB::raw("COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)"));
        
        $topIsu = \App\Models\Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->select('nama_item_snapshot', DB::raw('count(*) as total'))->whereNotNull('nama_item_snapshot')->groupBy('nama_item_snapshot')->orderByDesc('total')->take(3)->get();
        
        $nama1 = $topIsu->get(0)?->nama_item_snapshot ?? 'Lainnya';
        $p1 = ($topIsu->get(0) && $totalUsulan > 0) ? round(($topIsu->get(0)->total / $totalUsulan) * 100, 1) : 0;
        $nama2 = $topIsu->get(1)?->nama_item_snapshot ?? 'Lainnya';
        $p2 = ($topIsu->get(1) && $totalUsulan > 0) ? round(($topIsu->get(1)->total / $totalUsulan) * 100, 1) : 0;
        $nama3 = $topIsu->get(2)?->nama_item_snapshot ?? 'Lainnya';
        $p3 = ($topIsu->get(2) && $totalUsulan > 0) ? round(($topIsu->get(2)->total / $totalUsulan) * 100, 1) : 0;

        $avgRelevansi = \App\Models\EvaluasiRelevansi::whereHas('konsepKelurahan', fn($q) => $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif))->avg('skor_relevansi') ?? 0;
        $usulanYatim = \App\Models\Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->whereNull('ai_sasaran_id')->count();
        $persenYatim = $totalUsulan > 0 ? round(($usulanYatim / $totalUsulan) * 100, 1) : 0;
        $kampungAsal = \App\Models\KonsepKampung::whereHas('konsepKelurahan', fn($q) => $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif))->where('ai_skor_kualitas', '<', 60)->count();

        try {
            $prompt = "Anda adalah Analis Perencanaan Pembangunan Daerah. Tuliskan executive summary berdasarkan data berikut:\n";
            $prompt .= "- Total Usulan: {$totalUsulan}.\n";
            $prompt .= "- Top 3 Isu: {$nama1} ({$p1}%), {$nama2} ({$p2}%), {$nama3} ({$p3}%).\n";
            $prompt .= "- Total Estimasi Biaya Warga: Rp " . number_format($totalEstimasiWarga, 0, ',', '.') . ".\n";
            $prompt .= "- Total Pagu Anggaran Disetujui: Rp " . number_format($totalPaguDisetujui, 0, ',', '.') . ".\n";
            $prompt .= "- Usulan Belum Terpetakan: {$usulanYatim} usulan ({$persenYatim}%).\n";
            $prompt .= "- Skor Kualitas Perencanaan (AI): " . round($avgRelevansi, 1) . "%.\n";
            $prompt .= "- Kampung isian asal-asalan: {$kampungAsal} kampung.\n\n";
            
            $prompt .= "KEMBALIKAN HANYA FORMAT JSON MURNI TANPA MARKDOWN DENGAN STRUKTUR: {\"p1\": \"...\", \"p2\": \"...\", \"p3\": \"...\"}";

            $res = app(\App\Services\AiMatchingService::class)->generateInsight($prompt);
            $resClean = preg_replace('/```json/i', '', $res);
            $resClean = preg_replace('/```/', '', $resClean);
            $data = json_decode(trim($resClean), true);

            if (is_array($data) && isset($data['p1'], $data['p2'], $data['p3'])) {
                $paragraphs = [$data['p1'], $data['p2'], $data['p3']];
            } else {
                throw new \Exception('Format JSON dari AI tidak valid.');
            }
        } catch (\Throwable $e) {
            \Log::error('Gagal generate insight: ' . $e->getMessage());
            $paragraphs = [
                "Dari total {$totalUsulan} usulan warga, sektor {$nama1} mendominasi dengan porsi {$p1}%, diikuti {$nama2} ({$p2}%) dan {$nama3} ({$p3}%). Total estimasi biaya yang diminta masyarakat mencapai Rp " . number_format($totalEstimasiWarga, 0, ',', '.') . " dengan pagu yang disetujui sebesar Rp " . number_format($totalPaguDisetujui, 0, ',', '.') . ".",
                "Kualitas penyerapan aspirasi masih menghadapi tantangan. Sebanyak {$persenYatim}% usulan belum terpetakan ke Sasaran RPJMD, rata-rata skor relevansi perencanaan menyentuh " . round($avgRelevansi, 1) . "%, dan terdapat {$kampungAsal} kampung dengan kualitas isian yang perlu dibenahi.",
                "Diperlukan optimalisasi koordinasi lintas OPD untuk sinkronisasi program, serta bimbingan teknis bagi operator kelurahan guna memastikan seluruh aspirasi masyarakat dapat terakomodasi secara komprehensif di tahun anggaran berikutnya."
            ];
        }

        // Simpan ke cache dengan fingerprint
        Cache::put($cacheKey, ['fingerprint' => $fingerprint, 'paragraphs' => $paragraphs], now()->addDays(30));

        return response()->json(['status' => 'success', 'data' => $paragraphs, 'cached' => false]);
    }

    public function insightDetail()
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();

        // 1. SMART CACHE: Cek Fingerprint
        $lastUsulanUpdate = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->max('updated_at');
        $lastKonsepUpdate = KonsepKelurahan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->max('updated_at');
        $fingerprint = md5($lastUsulanUpdate . '|' . $lastKonsepUpdate . '|' . $tahunAktif);
        
        $cacheKey = "exec_insight_detail_{$tenantId}_{$tahunAktif}";
        $cachedData = Cache::get($cacheKey);

        if ($cachedData && isset($cachedData['fingerprint']) && $cachedData['fingerprint'] === $fingerprint) {
            return view('operator.eksekutif.insight-detail', [
                'tahunAktif' => $tahunAktif,
                'insight' => $cachedData['data'],
                'isCached' => true
            ]);
        }

        // 2. JIKA DATA BERUBAH, KUMPULKAN DATA UNTUK AI
        $totalUsulan = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->count();
        
        // Warga vs Operator (Inisiatif)
        $countWarga = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)
            ->where(function($q) { $q->where('sumber_usulan', \App\Enums\SumberUsulan::WARGA->value)->orWhereNull('sumber_usulan'); })->count();
        $countOperator = $totalUsulan - $countWarga;
        $pctWarga = $totalUsulan > 0 ? round(($countWarga / $totalUsulan) * 100, 1) : 0;
        $pctOperator = $totalUsulan > 0 ? round(($countOperator / $totalUsulan) * 100, 1) : 0;

        // Top Kampung
        $topKampung = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)
            ->select('id_kampung', DB::raw('count(*) as total'))
            ->whereNotNull('id_kampung')
            ->groupBy('id_kampung')
            ->orderByDesc('total')
            ->take(3)
            ->with('kampung:id,nama')
            ->get();
        $namaKampung = $topKampung->map(fn($k) => ($k->kampung?->nama ?? 'Tanpa Kampung') . " ({$k->total} usulan)")->implode(', ');

        // Top Kategori
        $topKategori = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)
            ->select('id_kategori_item', DB::raw('count(*) as total'))
            ->whereNotNull('id_kategori_item')
            ->groupBy('id_kategori_item')
            ->orderByDesc('total')
            ->take(3)
            ->with('kategoriItem:id,nama_kategori')
            ->get();
        $namaKategori = $topKategori->map(fn($k) => ($k->kategoriItem?->nama_kategori ?? 'Umum') . " ({$k->total} usulan)")->implode(', ');

        $avgRelevansi = EvaluasiRelevansi::whereHas('konsepKelurahan', fn($q) => $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif))->avg('skor_relevansi') ?? 0;
        $kampungAsal = KonsepKampung::whereHas('konsepKelurahan', fn($q) => $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif))->where('ai_skor_kualitas', '<', 60)->count();

        // 3. GENERATE AI (Hanya jika cache kosong / data berubah)
        try {
            $prompt = "Anda adalah Analis Perencanaan Pembangunan Daerah (Bappeda). Tuliskan Analisis Insight Eksekutif Detail berdasarkan data Musrenbang Tahun {$tahunAktif} berikut:\n";
            $prompt .= "- Total Usulan: {$totalUsulan}.\n";
            $prompt .= "- Komposisi Sumber: {$pctWarga}% Aspirasi Warga asli, {$pctOperator}% Inisiatif Operator (Kelurahan/Kecamatan).\n";
            $prompt .= "- Top 3 Kampung Paling Aktif: {$namaKampung}.\n";
            $prompt .= "- Top 3 Kategori/Isu Terbanyak: {$namaKategori}.\n";
            $prompt .= "- Skor Kualitas Perencanaan (AI): " . round($avgRelevansi, 1) . "%.\n";
            $prompt .= "- Jumlah Kampung dengan isian asal-asalan (kualitas < 60): {$kampungAsal} kampung.\n\n";

            $prompt .= "KEMBALIKAN HANYA FORMAT JSON MURNI DENGAN STRUKTUR SEPERTI INI:\n";
            $prompt .= "{\n";
            $prompt .= "  \"summary\": \"Tulis ringkasan eksekutif 2-3 paragraf. Pisahkan dengan \\n\\n. Soroti partisipasi total dan pergeseran isu utama.\",\n";
            $prompt .= "  \"partisipasi\": \"Tulis 1 paragraf analisis mendalam tentang perbandingan usulan warga vs operator. Berikan pendapat Anda apakah kualitas usulan warga lebih substansial dibanding usulan rutin operator.\",\n";
            $prompt .= "  \"kampung_watchlist\": \"Tulis 1 paragraf yang menyoroti kampung-kampung paling aktif atau kampung dengan kualitas isian yang buruk berdasarkan data.\",\n";
            $prompt .= "  \"rekomendasi\": [\n";
            $prompt .= "     \"Poin rekomendasi strategis 1 untuk Kepala Daerah.\",\n";
            $prompt .= "     \"Poin rekomendasi strategis 2.\",\n";
            $prompt .= "     \"Poin rekomendasi strategis 3.\"\n";
            $prompt .= "  ]\n";
            $prompt .= "}\n";

            $res = app(\App\Services\AiMatchingService::class)->generateInsight($prompt);
            $resClean = preg_replace('/```json/i', '', $res);
            $resClean = preg_replace('/```/', '', $resClean);
            $insight = json_decode(trim($resClean), true);

            if (!is_array($insight) || !isset($insight['summary'])) {
                throw new \Exception('Format JSON dari AI tidak valid.');
            }

        } catch (\Throwable $e) {
            \Log::error('Gagal generate insight detail: ' . $e->getMessage());
            // Fallback data jika AI error
            $insight = [
                'summary' => "Berdasarkan data Musrenbang {$tahunAktif}, terkumpul {$totalUsulan} usulan. Data dianalisis lebih lanjut untuk melihat keseimbangan partisipasi warga.",
                'partisipasi' => "Terdapat {$pctWarga}% usulan murni dari warga dan {$pctOperator}% merupakan inisiatif operator. Diperlukan sinergi agar inisiatif operator tetap mendukung kebutuhan dasar warga.",
                'kampung_watchlist' => "Kampung paling aktif: {$namaKampung}. Terdapat {$kampungAsal} kampung dengan isian yang perlu dibenahi.",
                'rekomendasi' => [
                    "Lakukan pembinaan teknis (bimtek) kepada operator kampung untuk meningkatkan kualitas usulan.",
                    "Sinkronisasikan usulan warga dengan program prioritas OPD.",
                    "Alokasikan pagu anggaran yang proporsional berdasarkan tingkat partisipasi warga."
                ]
            ];
        }

        // 4. Simpan ke Cache (30 hari)
        Cache::put($cacheKey, ['fingerprint' => $fingerprint, 'data' => $insight], now()->addDays(30));

        return view('operator.eksekutif.insight-detail', [
            'tahunAktif' => $tahunAktif,
            'insight' => $insight,
            'isCached' => false,
            'totalUsulan' => $totalUsulan,
            'countWarga' => $countWarga,
            'countOperator' => $countOperator
        ]);
    }

    public function peta()
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();
        $tahunTersedia = Usulan::where('tenant_id', $tenantId)->distinct()->orderByDesc('tahun_siklus')->pluck('tahun_siklus');
        if (!$tahunTersedia->contains($tahunAktif)) { $tahunTersedia->push($tahunAktif); }
        
        $kecamatans = \App\Models\Wilayah::where('tenant_id', $tenantId)->where('level', 'KECAMATAN')->orderBy('nama')->get();
        $kelurahans = \App\Models\Wilayah::where('tenant_id', $tenantId)->where('level', 'KELURAHAN')->orderBy('nama')->get();
        
        // ✅ TAMBAHAN BARU: Ambil data Kampung
        $kampungs = \App\Models\Wilayah::where('tenant_id', $tenantId)->where('level', 'KAMPUNG')->orderBy('nama')->get();
        
        $kategoris = \App\Models\KategoriItem::where('tenant_id', $tenantId)
            ->where('aktif', true)
            ->orderBy('nama_kategori')
            ->get(['id', 'nama_kategori', 'tahun_kamus']); // ✅ Tambahkan tahun_kamus

        $kodeTenant = strtolower(app()->bound('tenant') ? app('tenant')->kode_tenant : 'yog');
        $urlGeoKampung = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kampung.geojson']);
        $urlGeoKelurahan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kelurahan.geojson']);
        $urlGeoKecamatan = route('geojson.serve', ['tenant' => $kodeTenant, 'file' => 'batas_kecamatan.geojson']);

        // ✅ Tambahkan 'kampungs' ke dalam compact
        return view('operator.eksekutif.peta', compact('tahunAktif', 'tahunTersedia', 'kecamatans', 'kelurahans', 'kampungs', 'kategoris', 'urlGeoKelurahan', 'urlGeoKecamatan', 'urlGeoKampung'));
    }

    public function getWilayahProfile(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();
        
        $namaWilayahRaw = $request->query('nama');
        $level = strtoupper($request->query('level')); 

        if (!$namaWilayahRaw || !in_array($level, ['KECAMATAN', 'KELURAHAN', 'KAMPUNG'])) {
            return response()->json(['error' => 'Parameter tidak valid'], 400);
        }

        // Bersihkan awalan nama
        $namaWilayahClean = preg_replace('/^(KEC\.|KECAMATAN|KEL\.|KELURAHAN|KAMPUNG|KEMANTREN|KAPANEWON)\s+/i', '', $namaWilayahRaw);
        $namaWilayahClean = trim($namaWilayahClean);

        $wilayah = \App\Models\Wilayah::where('tenant_id', $tenantId)
            ->where('level', $level)
            ->where('nama', 'ilike', $namaWilayahClean)
            ->first();

        if (!$wilayah) {
            return response()->json(['error' => 'Wilayah tidak ditemukan di database.'], 404);
        }

        $queryBase = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif);

        if ($level === 'KECAMATAN') {
            $kelurahanIds = \App\Models\Wilayah::where('id_induk', $wilayah->id)->pluck('id')->toArray();
            $queryBase->where(function($q) use ($wilayah, $kelurahanIds) {
                $q->where('id_wilayah', $wilayah->id)->orWhereIn('id_wilayah', $kelurahanIds);
            });
        } elseif ($level === 'KELURAHAN') {
            $queryBase->where('id_wilayah', $wilayah->id);
        } elseif ($level === 'KAMPUNG') {
            $queryBase->where('id_kampung', $wilayah->id);
        }

        // 1. Total Usulan
        $totalUsulan = (clone $queryBase)->count();

        // 2. Total Estimasi Warga
        $rumusEstimasi = "(CASE WHEN COALESCE(estimasi_harga_warga, 0) > 0 THEN estimasi_harga_warga ELSE (COALESCE(volume_nilai,0) * ((COALESCE(harga_satuan_min_snapshot,0) + COALESCE(harga_satuan_max_snapshot,0)) / 2)) END)";
        $totalEstimasi = (clone $queryBase)->sum(DB::raw($rumusEstimasi));

        // 3. Pagu Disetujui (Hanya Kewenangan Wilayah)
        $queryPagu = (clone $queryBase)->whereIn('status', [
            \App\Enums\StatusUsulan::KEWENANGAN_KELURAHAN->value,
            \App\Enums\StatusUsulan::KEWENANGAN_KECAMATAN->value,
        ]);
        $totalPaguWilayah = $queryPagu->sum(DB::raw('COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)'));

        // 4. Breakdown (Rincian Alokasi)
        $statusGroups = [
            'kelurahan' => [\App\Enums\StatusUsulan::KEWENANGAN_KELURAHAN->value],
            'kecamatan' => [\App\Enums\StatusUsulan::KEWENANGAN_KECAMATAN->value],
            'skpd' => [\App\Enums\StatusUsulan::DITERUSKAN_KE_SKPD->value, \App\Enums\StatusUsulan::DITINDAKLANJUTI->value, \App\Enums\StatusUsulan::DITANGGAPI_BELUM_TINDAK->value],
            'rekap' => [\App\Enums\StatusUsulan::MASUK_REKAP_KOTA->value, \App\Enums\StatusUsulan::SELESAI->value],
            'belum' => [\App\Enums\StatusUsulan::USULAN_BARU->value, \App\Enums\StatusUsulan::DIVERIFIKASI->value, \App\Enums\StatusUsulan::DITERUSKAN_KE_KECAMATAN->value, \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_KELURAHAN->value, \App\Enums\StatusUsulan::DIKEMBALIKAN_KE_KECAMATAN->value],
            'ditolak' => [\App\Enums\StatusUsulan::DITOLAK_KELURAHAN->value, \App\Enums\StatusUsulan::DITOLAK_KECAMATAN->value, \App\Enums\StatusUsulan::DITOLAK_SKPD->value]
        ];

        $breakdown = [];
        foreach ($statusGroups as $key => $statuses) {
            $q = (clone $queryBase)->whereIn('status', $statuses);
            // Jika pagu kosong, gunakan estimasi (khusus SKPD & Rekap)
            $nilai = $q->sum(DB::raw("CASE 
                WHEN (COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)) > 0 
                THEN (COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0))
                ELSE {$rumusEstimasi} END"));
            $breakdown[$key] = $nilai;
        }

        // 5. Top Kategori
        $topKategori = (clone $queryBase)
            ->select('id_kategori_item', DB::raw('count(*) as total'))
            ->whereNotNull('id_kategori_item')
            ->groupBy('id_kategori_item')
            ->orderByDesc('total')
            ->take(3)
            ->with('kategoriItem:id,nama_kategori')
            ->get()
            ->map(fn($item) => [
                'nama' => $item->kategoriItem ? $item->kategoriItem->nama_kategori : 'Umum',
                'total' => $item->total
            ]);

        return response()->json([
            'nama_wilayah' => $wilayah->nama,
            'level' => $level,
            'total_usulan' => $totalUsulan,
            'total_estimasi' => $totalEstimasi,
            'total_pagu_wilayah' => $totalPaguWilayah,
            'breakdown' => $breakdown,
            'top_kategori' => $topKategori
        ]);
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

        $totalUsulanAll = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->count();
        
        $sasaranStats = VisiMisi::where('tenant_id', $tenantId)
            ->where('level', 'SASARAN')
            ->where('tahun_mulai', '<=', $tahunAktif)
            ->where('tahun_akhir', '>=', $tahunAktif)
            ->withCount(['aiUsulans' => function($q) use ($tenantId, $tahunAktif) {
                $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif);
            }])
            ->orderBy('id')
            ->get()
            ->map(function($sasaran) use ($totalUsulanAll) {
                $sasaran->total_usulan_ai = $sasaran->ai_usulans_count;
                $sasaran->persen_ai = $totalUsulanAll > 0 ? round(($sasaran->total_usulan_ai / $totalUsulanAll) * 100, 1) : 0;
                return $sasaran;
            });

        $usulanBelumTerpetakan = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->whereNull('ai_sasaran_id')->count();
        $persenBelumTerpetakan = $totalUsulanAll > 0 ? round(($usulanBelumTerpetakan / $totalUsulanAll) * 100, 1) : 0;

        // Ambil waktu terakhir
        $lastSasaran = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif)->max('ai_dianalisis_pada');
        $terakhirDiperbarui = $lastSasaran ? \Carbon\Carbon::parse($lastSasaran) : null;

        return view('operator.eksekutif.analisis', compact(
            'tahunAktif', 'sasaranStats', 'totalUsulanAll', 'usulanBelumTerpetakan', 'persenBelumTerpetakan', 'terakhirDiperbarui'
        ));
    }

    public function analisisPerencanaan()
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();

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
            })->sortByDesc('skor_akhir')->values();

        $lastRelevansi = EvaluasiRelevansi::whereHas('konsepKelurahan', fn($q) => $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif))->max('updated_at');
        $terakhirDiperbarui = $lastRelevansi ? \Carbon\Carbon::parse($lastRelevansi) : null;

        return view('operator.eksekutif.analisis-perencanaan', compact(
            'tahunAktif', 'totalDievaluasi', 'avgSkor', 'persenSangat', 'persenCukup', 'persenKurang', 'kualitas', 'terakhirDiperbarui'
        ));
    }

    public function analisisKampung()
    {
        $tenantId = auth()->user()->tenant_id;
        $tahunAktif = tahun_siklus_aktif();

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
            })->sortBy('skor_kualitas')->values();

        $rataKualitasKampung = $kualitasKampung->count() > 0 ? round($kualitasKampung->avg('skor_kualitas'), 1) : 0;
        $kampungAsalAsalan = $kualitasKampung->where('skor_kualitas', '<', 60)->count();

        $lastKampung = KonsepKampung::whereHas('konsepKelurahan', function($q) use ($tenantId, $tahunAktif) {
                $q->where('tenant_id', $tenantId)->where('tahun_siklus', $tahunAktif);
            })->max('ai_dianalisis_pada');
        $terakhirDiperbarui = $lastKampung ? \Carbon\Carbon::parse($lastKampung) : null;

        return view('operator.eksekutif.analisis-kampung', compact(
            'tahunAktif', 'kualitasKampung', 'rataKualitasKampung', 'kampungAsalAsalan', 'terakhirDiperbarui'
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

    public function sasaranKhusus(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $tahun = (int) $request->query('tahun', tahun_siklus_aktif());
        $kecamatanId = $request->query('kecamatan');
        $kelurahanId = $request->query('kelurahan');
        $kampungId = $request->query('kampung');

        $query = Usulan::where('tenant_id', $tenantId)->where('tahun_siklus', $tahun);

        // Filter wilayah cascading
        if ($kampungId) {
            $query->where('id_kampung', $kampungId);
        } elseif ($kelurahanId) {
            $query->where('id_wilayah', $kelurahanId);
        } elseif ($kecamatanId) {
            $kelurahanIds = \App\Models\Wilayah::where('id_induk', $kecamatanId)->pluck('id')->toArray();
            $query->where(function($q) use ($kecamatanId, $kelurahanIds) {
                $q->where('id_wilayah', $kecamatanId)->orWhereIn('id_wilayah', $kelurahanIds);
            });
        }

        $totalUsulan = (clone $query)->count();

        // Rumus Anggaran Efektif (prioritas pagu, fallback ke estimasi)
        $rumusAnggaran = "(CASE 
            WHEN (COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0)) > 0 
            THEN (COALESCE(pembiayaan_kelurahan,0) + COALESCE(pembiayaan_pd,0) + COALESCE(pembiayaan_lain,0))
            ELSE (CASE 
                WHEN COALESCE(estimasi_harga_warga, 0) > 0 THEN estimasi_harga_warga 
                ELSE (COALESCE(volume_nilai,0) * ((COALESCE(harga_satuan_min_snapshot,0) + COALESCE(harga_satuan_max_snapshot,0)) / 2))
            END)
        END)";

        $totalAnggaran = (clone $query)->sum(DB::raw($rumusAnggaran));

        // Total usulan dengan minimal 1 sasaran khusus
        $totalUsulanKhusus = (clone $query)->where(function($q) {
            $q->where('sasaran_lansia', true)
              ->orWhere('sasaran_perempuan', true)
              ->orWhere('sasaran_anak', true)
              ->orWhere('sasaran_difabel', true)
              ->orWhere('sasaran_miskin', true);
        })->count();

        // Data per sasaran
        $sasaranList = [
            ['key' => 'lansia', 'label' => 'Lansia', 'color' => '#F59E0B'],
            ['key' => 'perempuan', 'label' => 'Perempuan', 'color' => '#EC4899'],
            ['key' => 'anak', 'label' => 'Anak', 'color' => '#10B981'],
            ['key' => 'difabel', 'label' => 'Difabel', 'color' => '#8B5CF6'],
            ['key' => 'miskin', 'label' => 'Miskin', 'color' => '#EF4444'],
        ];

        $sasaranStats = [];
        foreach ($sasaranList as $s) {
            $count = (clone $query)->where('sasaran_' . $s['key'], true)->count();
            $anggaran = (clone $query)->where('sasaran_' . $s['key'], true)->sum(DB::raw($rumusAnggaran));
            $sasaranStats[] = [
                'key' => $s['key'],
                'label' => $s['label'],
                'color' => $s['color'],
                'count' => $count,
                'percent' => $totalUsulan > 0 ? round(($count / $totalUsulan) * 100, 1) : 0,
                'anggaran' => $anggaran,
                'anggaran_percent' => $totalAnggaran > 0 ? round(($anggaran / $totalAnggaran) * 100, 1) : 0,
            ];
        }

        // Data dropdown cascading
        $kecamatans = \App\Models\Wilayah::where('tenant_id', $tenantId)->where('level', 'KECAMATAN')->orderBy('nama')->get();
        $kelurahans = \App\Models\Wilayah::where('tenant_id', $tenantId)->where('level', 'KELURAHAN')->orderBy('nama')->get();
        $kampungs = \App\Models\Wilayah::where('tenant_id', $tenantId)->where('level', 'KAMPUNG')->orderBy('nama')->get();
        $tahunTersedia = Usulan::where('tenant_id', $tenantId)->distinct()->orderByDesc('tahun_siklus')->pluck('tahun_siklus');
        if (!$tahunTersedia->contains($tahun)) $tahunTersedia->push($tahun);

        return view('operator.eksekutif.sasaran-khusus', compact(
            'tahun', 'tahunTersedia', 'kecamatanId', 'kelurahanId', 'kampungId',
            'totalUsulan', 'totalAnggaran', 'totalUsulanKhusus', 'sasaranStats',
            'kecamatans', 'kelurahans', 'kampungs'
        ));
    }
}