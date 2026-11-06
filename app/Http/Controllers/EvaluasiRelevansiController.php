<?php

namespace App\Http\Controllers;

use App\Models\KonsepKelurahan;
use App\Models\EvaluasiRelevansi;
use App\Models\Usulan;
use App\Services\AiMatchingService;
use App\Enums\Role;
use Illuminate\Http\Request;

class EvaluasiRelevansiController extends Controller
{
    public function __construct(private AiMatchingService $aiService) {}

    /**
     * Guard: hanya Koordinator Bappeda / Admin.
     */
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
                    ->whereNotNull('embedding_vector')
                    ->count();

                $evaluasi = EvaluasiRelevansi::where('id_konsep_kelurahan', $k->id);
                $k->sudah_dievaluasi = $evaluasi->count();
                $k->avg_skor = round($evaluasi->avg('skor_relevansi') ?? 0, 2);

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

    /**
     * Trigger analisis per kelurahan (bisa diulang).
     */
    public function analisis(KonsepKelurahan $konsep)
    {
        $this->authorizeKoordinator();

        try {
            // 1. Generate embedding Form 1 (selalu di-refresh)
            $this->aiService->generateEmbeddingKonsep($konsep);
            $konsep->refresh();

            // 2. Hitung relevansi semua Form 2 di kelurahan ini
            $result = $this->aiService->hitungRelevansiPerKelurahan($konsep);

            // 3. Hitung rata-rata skor terbaru
            $avgSkor = round(
                EvaluasiRelevansi::where('id_konsep_kelurahan', $konsep->id)->avg('skor_relevansi') ?? 0,
                2
            );

            return response()->json([
                'success' => true,
                'berhasil' => $result['berhasil'],
                'gagal' => $result['gagal'],
                'total' => $result['total'],
                'avg_skor' => $avgSkor,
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
}