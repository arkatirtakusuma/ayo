<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\Usulan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class DeleteUsulanTanpaKoordinat extends Command
{
    protected $signature = 'ayo:delete-usulan-tanpa-koordinat
                            {--tenant= : ID tenant (kosongkan untuk interaktif)}
                            {--tahun= : Tahun siklus (default: tahun aktif)}
                            {--no-backup : Jangan backup sebelum hapus (default: backup aktif)}
                            {--force : Skip konfirmasi}';

    protected $description = 'Hapus permanen usulan yang tidak punya koordinat (lokasi_pekerjaan & lokasi_pelapor null) beserta semua relasinya. Sebagai safety, data di-backup dulu ke JSON.';

    public function handle(): int
    {
        $tenantId = $this->option('tenant') ?: $this->askTenant();
        $tenant   = Tenant::find($tenantId);
        if (!$tenant) {
            $this->error("Tenant ID {$tenantId} tidak ditemukan.");
            return self::FAILURE;
        }

        $tahun = $this->option('tahun') ?: tahun_siklus_aktif();

        $this->info("Tenant : {$tenant->nama_pemda} ({$tenant->kode_tenant})");
        $this->info("Tahun  : {$tahun}");
        $this->newLine();

        // Cari usulan yang akan dihapus
        $usulans = Usulan::where('tenant_id', $tenant->id)
            ->where('tahun_siklus', $tahun)
            ->whereNull('lokasi_pekerjaan')
            ->whereNull('lokasi_pelapor')
            ->get();

        if ($usulans->isEmpty()) {
            $this->info('✅ Tidak ada usulan tanpa koordinat. Tidak ada yang dihapus.');
            return self::SUCCESS;
        }

        $this->warn("Ditemukan {$usulans->count()} usulan TANPA koordinat.");
        $this->newLine();

        // Ringkasan per status
        $perStatus = $usulans->groupBy(fn ($u) => $u->status instanceof \BackedEnum ? $u->status->value : (string) $u->status);
        $this->info('Ringkasan per status:');
        foreach ($perStatus as $status => $items) {
            $this->line("  • {$status} : {$items->count()}");
        }
        $this->newLine();

        // Deteksi record terkait
        $ids = $usulans->pluck('id')->all();
        $relasiDef = [
            'riwayat_status'       => ['id_usulan', null],
            'penolakan'            => ['id_usulan', null],
            'keputusan_kewenangan' => ['id_usulan', null],
            'pertanyaan_progres'   => ['id_usulan', null],
            'rekap_kota'           => ['id_usulan', null],
            'notifikasi'           => ['id_usulan', null],
            'evaluasi_relevansi'   => ['id_usulan', null],
            'penerusan_skpd'       => ['id_usulan', null],
        ];
        $relatedCounts = [];
        foreach ($relasiDef as $tbl => [$fk]) {
            if (Schema::hasTable($tbl)) {
                $relatedCounts[$tbl] = DB::table($tbl)->whereIn($fk, $ids)->count();
            }
        }

        // BuktiDukung (anak dari PenerusanSkpd)
        $penerusanIds = Schema::hasTable('penerusan_skpd')
            ? DB::table('penerusan_skpd')->whereIn('id_usulan', $ids)->pluck('id')->all()
            : [];
        if (!empty($penerusanIds)) {
            if (Schema::hasTable('bukti_dukung')) {
                $relatedCounts['bukti_dukung'] = DB::table('bukti_dukung')->whereIn('id_penerusan', $penerusanIds)->count();
            }
            if (Schema::hasTable('pengajuan_perpanjangan')) {
                $relatedCounts['pengajuan_perpanjangan'] = DB::table('pengajuan_perpanjangan')->whereIn('id_penerusan', $penerusanIds)->count();
            }
        }

        $this->info('Record terkait yang akan ikut TERHAPUS:');
        foreach ($relatedCounts as $tbl => $n) {
            $this->line("  • {$tbl} : {$n}");
        }
        $this->newLine();

        $this->info('Daftar usulan yang akan dihapus:');
        foreach ($usulans as $u) {
            $status = $u->status instanceof \BackedEnum ? $u->status->value : (string) $u->status;
            $this->line("  • {$u->kode_ayo} | {$status} | {$u->nama_item_snapshot}");
        }
        $this->newLine();

        // Backup otomatis (default: ya)
        if (!$this->option('no-backup')) {
            $dir = storage_path('app/backup-usulan-hapus');
            if (!File::isDirectory($dir)) {
                File::makeDirectory($dir, 0755, true);
            }
            $filename = "usulan-hapus-{$tenant->kode_tenant}-{$tahun}-" . date('YmdHis') . '.json';
            $path     = $dir . DIRECTORY_SEPARATOR . $filename;
            $payload  = [
                'tenant'        => $tenant->toArray(),
                'tahun'         => $tahun,
                'deleted_at'    => now()->toDateTimeString(),
                'deleted_count' => $usulans->count(),
                'related'       => $relatedCounts,
                'usulans'       => $usulans->toArray(),
            ];
            File::put($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            $this->info("📦 Backup tersimpan: {$path}");
            $this->newLine();
        }

        // Konfirmasi
        if (!$this->option('force')) {
            $ok = $this->confirm('Yakin HAPUS PERMANEN ' . $usulans->count() . ' usulan beserta semua relasinya?', false);
            if (!$ok) {
                $this->info('Dibatalkan.');
                return self::SUCCESS;
            }
        }

        DB::beginTransaction();
        try {
            // 1. Hapus file fisik BuktiDukung + record BuktiDukung + PengajuanPerpanjangan
            if (!empty($penerusanIds)) {
                if (Schema::hasTable('bukti_dukung')) {
                    $buktiFiles = DB::table('bukti_dukung')->whereIn('id_penerusan', $penerusanIds)->pluck('path')->all();
                    foreach ($buktiFiles as $fp) {
                        $diskPath = storage_path('app/public/' . $fp);
                        if ($fp && File::exists($diskPath)) {
                            File::delete($diskPath);
                        }
                    }
                    DB::table('bukti_dukung')->whereIn('id_penerusan', $penerusanIds)->delete();
                }
                if (Schema::hasTable('pengajuan_perpanjangan')) {
                    DB::table('pengajuan_perpanjangan')->whereIn('id_penerusan', $penerusanIds)->delete();
                }
            }

            // 2. Hapus anak level usulan
            $anakTables = [
                'riwayat_status'       => 'id_usulan',
                'penolakan'            => 'id_usulan',
                'keputusan_kewenangan' => 'id_usulan',
                'pertanyaan_progres'   => 'id_usulan',
                'rekap_kota'           => 'id_usulan',
                'notifikasi'           => 'id_usulan',
                'evaluasi_relevansi'   => 'id_usulan',
                'penerusan_skpd'       => 'id_usulan',
            ];
            foreach ($anakTables as $tbl => $fk) {
                if (Schema::hasTable($tbl)) {
                    DB::table($tbl)->whereIn($fk, $ids)->delete();
                }
            }

            // 3. Hapus usulan
            DB::table('usulan')->whereIn('id', $ids)->delete();

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('GAGAL: ' . $e->getMessage());
            return self::FAILURE;
        }

        $this->info("✅ Berhasil hapus " . count($ids) . " usulan beserta relasinya.");
        $this->newLine();
        $this->info('Verifikasi dengan: php artisan ayo:diagnose-peta');
        return self::SUCCESS;
    }

    private function askTenant(): int
    {
        $tenants = Tenant::all(['id', 'kode_tenant', 'nama_pemda']);
        $this->info('Daftar tenant:');
        foreach ($tenants as $t) {
            $this->line("  [{$t->id}] {$t->kode_tenant} — {$t->nama_pemda}");
        }
        return (int) $this->ask('Masukkan ID tenant', $tenants->first()->id);
    }
}