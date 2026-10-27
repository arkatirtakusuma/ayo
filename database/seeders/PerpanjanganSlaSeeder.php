<?php

namespace Database\Seeders;

use App\Enums\StatusTanggapan;
use App\Models\PenerusanSkpd;
use App\Models\PengajuanPerpanjangan;
use App\Models\User;
use Illuminate\Database\Seeder;

class PerpanjanganSlaSeeder extends Seeder
{
    public function run(): void
    {
        $bappeda      = User::where('email', 'bappeda@test.local')->firstOrFail();
        $operatorSkpd = User::where('email', 'dpupkp@test.local')->firstOrFail();

        $penerusan = PenerusanSkpd::where('status_tanggapan', StatusTanggapan::MENUNGGU)
            ->orderBy('id')
            ->limit(5)
            ->get();

        if ($penerusan->count() < 5) {
            $this->command->warn(
                "Butuh 5 penerusan MENUNGGU, ditemukan {$penerusan->count()}. Jalankan UsulanSeeder dulu."
            );
            return;
        }

        PengajuanPerpanjangan::whereIn('id_penerusan', $penerusan->pluck('id'))->delete();

        // [0] Pending — uji APPROVE
        PengajuanPerpanjangan::create([
            'id_penerusan'  => $penerusan[0]->id,
            'diajukan_oleh' => $operatorSkpd->id,
            'alasan'        => 'Koordinasi lintas OPD belum selesai, butuh waktu tambahan.',
            'diajukan_pada' => now()->subHours(6),
            'disetujui'     => null,
        ]);

        // [1] Pending — uji REJECT
        PengajuanPerpanjangan::create([
            'id_penerusan'  => $penerusan[1]->id,
            'diajukan_oleh' => $operatorSkpd->id,
            'alasan'        => 'Menunggu data teknis dari Dinas PU Provinsi.',
            'diajukan_pada' => now()->subHours(3),
            'disetujui'     => null,
        ]);

        // [2] Sudah disetujui — uji exclusion maks 1x
        PengajuanPerpanjangan::create([
            'id_penerusan'    => $penerusan[2]->id,
            'diajukan_oleh'   => $operatorSkpd->id,
            'alasan'          => 'Survey lapangan butuh waktu tambahan.',
            'diajukan_pada'   => now()->subDays(3),
            'disetujui'       => true,
            'disetujui_oleh'  => $bappeda->id,
            'disetujui_pada'  => now()->subDays(2),
            'catatan_bappeda' => 'Disetujui, koordinasi lintas OPD wajar.',
        ]);

        // [3] Sudah ditolak
        PengajuanPerpanjangan::create([
            'id_penerusan'    => $penerusan[3]->id,
            'diajukan_oleh'   => $operatorSkpd->id,
            'alasan'          => 'Ingin menambah waktu review internal.',
            'diajukan_pada'   => now()->subDays(2),
            'disetujui'       => false,
            'disetujui_oleh'  => $bappeda->id,
            'disetujui_pada'  => now()->subDay(),
            'catatan_bappeda' => 'Alasan belum cukup kuat, SLA tidak diperpanjang.',
        ]);

        $this->command->info('PerpanjanganSlaSeeder: 2 pending, 1 disetujui, 1 ditolak, 1 baseline.');
    }
}