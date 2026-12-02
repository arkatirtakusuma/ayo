<?php

namespace App\Console\Commands;

use App\Models\Wilayah;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SektoralStatus extends Command
{
    protected $signature = 'ayo:sektoral-status';
    protected $description = 'Ringkasan status data Sektoral di database (read-only, tidak mengubah apa pun)';

    public function handle()
    {
        $sampleKecamatan = Wilayah::withoutGlobalScopes()->where('level', 'KECAMATAN')->first();
        if (!$sampleKecamatan) {
            $this->error('Data Wilayah belum ada. Tidak bisa resolve tenant.');
            return 1;
        }
        $tenantId = $sampleKecamatan->tenant_id;

        $this->info('=== STATUS DATA SEKTORAL (Tenant ' . $tenantId . ') ===');
        $this->newLine();

        // 1. OPD
        $opdTotal = DB::table('sektoral_opd')->where('tenant_id', $tenantId)->count();
        $opdWithApi = DB::table('sektoral_opd')->where('tenant_id', $tenantId)->whereNotNull('id_api_satudata')->count();
        $this->line("OPD        : {$opdTotal} total ({$opdWithApi} punya ID API)");
        $this->newLine();

        // 2. Dataset — pisahkan seed (id_api NULL) vs API (id_api terisi)
        $dsTotal = DB::table('sektoral_dataset')->where('tenant_id', $tenantId)->count();
        $dsApi   = DB::table('sektoral_dataset')->where('tenant_id', $tenantId)->whereNotNull('id_api_satudata')->count();
        $dsSeed  = $dsTotal - $dsApi;
        $this->line("Dataset    : {$dsTotal} total ({$dsApi} dari API, {$dsSeed} dari seed)");
        $this->newLine();

        // 3. Nilai tahunan
        $totalNilai     = DB::table('sektoral_nilai')->count();
        $dsWithNilai    = DB::table('sektoral_nilai')->distinct()->count('sektoral_dataset_id');
        $dsTanpaNilai   = $dsTotal - $dsWithNilai;
        $this->line("Nilai      : {$totalNilai} baris di {$dsWithNilai} dataset ({$dsTanpaNilai} dataset tanpa nilai)");
        $this->newLine();

        // 4. Indikator kecamatan
        $totalInd        = DB::table('sektoral_indikator')->count();
        $indWithWilayah  = DB::table('sektoral_indikator')->whereNotNull('id_wilayah')->count();
        $indNoWilayah    = $totalInd - $indWithWilayah;
        $dsWithInd       = $totalInd > 0 ? DB::table('sektoral_indikator')->distinct()->count('sektoral_dataset_id') : 0;
        $this->line("Indikator  : {$totalInd} baris di {$dsWithInd} dataset");
        $this->line("             punya id_wilayah: {$indWithWilayah}, NULL: {$indNoWilayah}");
        $this->newLine();

        // 5. Top 5 dataset dengan nilai tahunan terbanyak
        $this->line('TOP 5 dataset dengan nilai tahunan terbanyak:');
        $topNilai = DB::table('sektoral_nilai as n')
            ->join('sektoral_dataset as d', 'd.id', '=', 'n.sektoral_dataset_id')
            ->where('d.tenant_id', $tenantId)
            ->select('d.nama', DB::raw('count(*) as jml'))
            ->groupBy('d.id', 'd.nama')
            ->orderByDesc('jml')
            ->limit(5)
            ->get();
        if ($topNilai->isEmpty()) {
            $this->warn('   (Tidak ada nilai sama sekali)');
        } else {
            foreach ($topNilai as $t) {
                $this->line("   - {$t->nama}: {$t->jml} nilai");
            }
        }
        $this->newLine();

        // 6. Top 5 dataset dengan indikator kecamatan terbanyak
        $this->line('TOP 5 dataset dengan indikator kecamatan terbanyak:');
        $topInd = DB::table('sektoral_indikator as i')
            ->join('sektoral_dataset as d', 'd.id', '=', 'i.sektoral_dataset_id')
            ->where('d.tenant_id', $tenantId)
            ->select('d.nama', DB::raw('count(*) as jml'))
            ->groupBy('d.id', 'd.nama')
            ->orderByDesc('jml')
            ->limit(5)
            ->get();
        if ($topInd->isEmpty()) {
            $this->warn('   (Tidak ada indikator tersimpan sama sekali)');
        } else {
            foreach ($topInd as $t) {
                $this->line("   - {$t->nama}: {$t->jml} indikator");
            }
        }
        $this->newLine();

        // 7. Sync log terakhir
        $this->line('3 SYNC LOG terakhir:');
        $logs = DB::table('sektoral_sync_log')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('id')
            ->limit(3)
            ->get();
        foreach ($logs as $l) {
            $pesan = substr((string) ($l->pesan ?? ''), 0, 100);
            $this->line("   [{$l->created_at}] {$l->status} - {$pesan}");
        }

        return 0;
    }
}