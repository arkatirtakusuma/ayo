<?php

namespace App\Http\Controllers;

use App\Models\KonsepKelurahan;
use App\Models\EvaluasiRelevansi;
use App\Models\Usulan;
use App\Models\KonsepKampung;
use App\Services\AiMatchingService;
use App\Enums\Role;
use Illuminate\Http\Request;

class EvaluasiRelevansiController extends Controller
{
    public function __construct(private AiMatchingService $aiService) {}

    private function authorizeKoordinator(): void
    {
        $user = auth()->user();
        if ($user->role !== Role::ADMIN && ! $user->isKoordinatorBappeda()) {
            abort(403, 'Hanya Koordinator Bappeda yang dapat mengakses fitur ini.');
        }
    }

    public function index()
    {
        $this->authorizeKoordinator();

        $tahunAktif = tahun_siklus_aktif();

        $konseps = KonsepKelurahan::with(['wilayah.induk'])
            ->where('tahun_siklus', $tahunAktif)
            ->orderBy('id_wilayah')
            ->get()
            ->map(function ($k) {
                $k->total_usulan = Usulan::where('id_wilayah', $k->id_wilayah)
                    ->where('tahun_siklus', $k->tahun_siklus)
                    ->count();

                // 1. Waktu Relevansi Terakhir
                $evaluasi = EvaluasiRelevansi::where('id_konsep_kelurahan', $k->id);
                $k->sudah_dievaluasi = $evaluasi->count();
                $k->avg_skor = round($evaluasi->avg('skor_relevansi') ?? 0, 2);
                $k->last_relevansi_at = $evaluasi->max('updated_at');

                // 2. Waktu Sinkronisasi AI Terakhir (Ambil dari Usulan, Konsep Kelurahan, atau Kampung)
                $lastSyncUsulan = Usulan::where('id_wilayah', $k->id_wilayah)
                    ->where('tahun_siklus', $k->tahun_siklus)
                    ->max('ai_dianalisis_pada');
                
                $lastSyncKelurahan = $k->ai_dianalisis_pada;

                $lastSyncKampung = KonsepKampung::where('id_konsep_kelurahan', $k->id)
                    ->max('ai_dianalisis_pada');

                // Ambil waktu paling baru dari ketiganya
                $k->last_sinkronisasi_at = collect([$lastSyncUsulan, $lastSyncKelurahan, $lastSyncKampung])
                    ->filter()
                    ->map(fn($t) => \Carbon\Carbon::parse($t))
                    ->max();

                $k->punya_embedding = ! empty($k->embedding_vector);

                return $k;
            });

        $totalEvaluasi = EvaluasiRelevansi::whereHas('konsepKelurahan', fn ($q) =>
            $q->where('tahun_siklus', $tahunAktif)
        )->count();

        $globalAvg = EvaluasiRelevansi::whereHas('konsepKelurahan', fn ($q) =>
            $q->where('tahun_siklus', $tahunAktif)
        )->avg('skor_relevansi') ?? 0;

        return view('operator.bappeda.evaluasi-relevansi.index', [
            'konseps' => $konseps,
            'tahunAktif' => $tahunAktif,
            'totalEvaluasi' => $totalEvaluasi,
            'globalAvg' => round($globalAvg, 2),
        ]);
    }

    public function analisis(KonsepKelurahan $konsep)
    {
        $this->authorizeKoordinator();
        set_time_limit(300); 

        try {
            $this->aiService->generateEmbeddingKonsep($konsep);
            $konsep->refresh();

            $usulansMissing = Usulan::where('id_wilayah', $konsep->id_wilayah)
                ->where('tahun_siklus', $konsep->tahun_siklus)
                ->whereNull('embedding_vector')
                ->get();

            foreach ($usulansMissing as $u) {
                try {
                    $this->aiService->embedUsulan($u);
                    usleep(200000);
                } catch (\Throwable $e) {
                    \Log::warning("Gagal embed usulan ID {$u->id}: " . $e->getMessage());
                }
            }

            $result = $this->aiService->hitungRelevansiPerKelurahan($konsep);

            $avgSkor = round(
                EvaluasiRelevansi::where('id_konsep_kelurahan', $konsep->id)->avg('skor_relevansi') ?? 0,
                2
            );

            $newGlobalAvg = round(
                EvaluasiRelevansi::whereHas('konsepKelurahan', fn ($q) =>
                    $q->where('tahun_siklus', $konsep->tahun_siklus)
                )->avg('skor_relevansi') ?? 0,
                2
            );

            // Ambil waktu terbaru untuk dikirim ke JS
            $formattedTime = now()->translatedFormat('d M Y, H:i');

            return response()->json([
                'success' => true,
                'berhasil' => $result['berhasil'],
                'gagal' => $result['gagal'],
                'total' => $result['total'],
                'avg_skor' => $avgSkor,
                'global_avg' => $newGlobalAvg,
                'last_relevansi_at' => $formattedTime, // Kirim ke JS
                'message' => "Analisis selesai: {$result['berhasil']} dari {$result['total']} usulan berhasil dievaluasi.",
            ]);
        } catch (\Throwable $e) {
            \Log::error('Evaluasi Relevansi Error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal menganalisis: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function sinkronisasiAi(KonsepKelurahan $konsep)
    {
        $this->authorizeKoordinator();
        set_time_limit(600); 

        try {
            $tenantId = $konsep->tenant_id;
            $tahun = $konsep->tahun_siklus;
            
            $sasaranList = \App\Models\VisiMisi::where('tenant_id', $tenantId)
                ->where('level', 'SASARAN')
                ->where('tahun_mulai', '<=', $tahun)
                ->where('tahun_akhir', '>=', $tahun)
                ->get();

            if ($sasaranList->isEmpty()) {
                return response()->json(['success' => false, 'message' => 'Data Sasaran RPJMD tidak ditemukan untuk tahun ini.']);
            }

            $usulans = Usulan::where('id_wilayah', $konsep->id_wilayah)
                ->where('tahun_siklus', $tahun)
                ->whereNull('ai_sasaran_id')
                ->get();
            
            foreach ($usulans as $u) {
                $this->aiService->analisisSasaranUsulan($u, $sasaranList);
                usleep(300000); 
            }

            $kampungs = KonsepKampung::where('id_konsep_kelurahan', $konsep->id)->get();
            foreach ($kampungs as $k) {
                $this->aiService->analisisKualitasKonsepKampung($k, $konsep->tema_utama);
                usleep(300000);
            }

            $this->aiService->analisisSasaranKonsepKelurahan($konsep, $sasaranList);

            // Ambil waktu terbaru untuk sinkronisasi
            $formattedTime = now()->translatedFormat('d M Y, H:i');

            // Hitung total usulan riil di kelurahan ini
            $totalUsulanRiil = Usulan::where('id_wilayah', $konsep->id_wilayah)
                ->where('tahun_siklus', $tahun)
                ->count();

            $pesanUsulan = $usulans->count() > 0 
                ? "{$usulans->count()} usulan baru dipetakan" 
                : "0 usulan baru (semua dari {$totalUsulanRiil} usulan sudah dipetakan sebelumnya)";

            return response()->json([
                'success' => true,
                'total_usulan' => $usulans->count(),
                'total_kampung' => $kampungs->count(),
                'last_sinkronisasi_at' => $formattedTime,
                'message' => "Sinkronisasi Selesai: {$pesanUsulan}, dan {$kampungs->count()} kampung dianalisis.",
            ]);

        } catch (\Throwable $e) {
            \Log::error('Sinkronisasi AI Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Gagal: ' . $e->getMessage()], 500);
        }
    }
}