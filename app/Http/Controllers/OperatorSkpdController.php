<?php

namespace App\Http\Controllers;

use App\Enums\StatusTanggapan;
use App\Enums\StatusUsulan;
use App\Models\BuktiDukung;
use App\Models\PenerusanSkpd;
use App\Models\PengajuanPerpanjangan;
use App\Models\Usulan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperatorSkpdController extends Controller
{
    /**
     * Antrean: penerusan yang berstatus MENUNGGU untuk SKPD user.
     */
    public function antrean(Request $request)
    {
        $user = $request->user();

        if (! $user->id_skpd) {
            abort(403, 'Akun Anda belum terhubung ke SKPD. Hubungi administrator.');
        }

        $query = PenerusanSkpd::with(['usulan', 'skpd'])
            ->where('id_skpd', $user->id_skpd)
            ->whereIn('status_tanggapan', [
                StatusTanggapan::MENUNGGU->value,
                StatusTanggapan::LEWAT_SLA->value,
            ]);

        $tab = $request->query('tab', 'semua');
        if ($tab === 'menunggu') {
            $query->where('status_tanggapan', StatusTanggapan::MENUNGGU->value);
        } elseif ($tab === 'lewat_sla') {
            $query->where('status_tanggapan', StatusTanggapan::LEWAT_SLA->value);
        }

        $penerusan = $query->orderBy('sla_deadline')->paginate(20);

        $stats = [
            'menunggu' => PenerusanSkpd::where('id_skpd', $user->id_skpd)
                ->where('status_tanggapan', StatusTanggapan::MENUNGGU->value)->count(),
            'hampir_sla' => PenerusanSkpd::where('id_skpd', $user->id_skpd)
                ->where('status_tanggapan', StatusTanggapan::MENUNGGU->value)
                ->whereNotNull('sla_deadline')
                ->whereBetween('sla_deadline', [now(), now()->addDays(2)])
                ->count(),
            'lewat_sla' => PenerusanSkpd::where('id_skpd', $user->id_skpd)
                ->where('status_tanggapan', StatusTanggapan::LEWAT_SLA->value)->count(),
            'ditindaklanjuti' => PenerusanSkpd::where('id_skpd', $user->id_skpd)
                ->where('status_tanggapan', StatusTanggapan::DITINDAKLANJUTI->value)->count(),
        ];

        return view('operator.skpd.antrean', compact('penerusan', 'stats', 'tab'));
    }

    /**
     * Semua penerusan (riwayat) untuk SKPD.
     */
    public function semua(Request $request)
    {
        $user = $request->user();

        $penerusan = PenerusanSkpd::with(['usulan', 'skpd'])
            ->where('id_skpd', $user->id_skpd)
            ->orderByDesc('tanggal_terus')
            ->paginate(20);

        return view('operator.skpd.semua', compact('penerusan'));
    }

    /**
     * Detail penerusan + aksi.
     */
    public function detail(Request $request, int $id)
    {
        $user = $request->user();

        $penerusan = PenerusanSkpd::with([
            'usulan.wilayah.induk',
            'usulan.itemKamus.kategori',
            'usulan.riwayatStatus',
            'usulan.keputusanKewenangan.kriteria',
            'skpd',
            'skpdSaran',
            'buktiDukung.uploader',
            'pengajuanPerpanjangan',
        ])
            ->where('id_skpd', $user->id_skpd)
            ->findOrFail($id);

        $usulan = $penerusan->usulan;
        $sisaWaktu = app(\App\Services\SlaService::class)->sisaWaktu($penerusan->sla_deadline);

        // Cek permintaan perpanjangan yang pending
        $perpanjanganPending = $penerusan->pengajuanPerpanjangan()
            ->whereNull('disetujui')
            ->first();

        $canProcess = in_array($penerusan->status_tanggapan->value, [
            StatusTanggapan::MENUNGGU->value,
            StatusTanggapan::LEWAT_SLA->value,
        ]);

        return view('operator.skpd.detail', compact(
            'penerusan',
            'usulan',
            'sisaWaktu',
            'perpanjanganPending',
            'canProcess'
        ));
    }
}