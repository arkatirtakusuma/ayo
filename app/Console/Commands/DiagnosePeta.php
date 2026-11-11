<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\Usulan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DiagnosePeta extends Command
{
    protected $signature   = 'ayo:diagnose-peta';
    protected $description = 'Diagnosa kenapa angka KPI Dashboard Eksekutif berbeda dengan jumlah marker di Peta Usulan';

    public function handle(): int
    {
        $this->info('=== Daftar Tenant di Database ===');
        $tenants = Tenant::all(['id', 'kode_tenant', 'nama_pemda']);
        if ($tenants->isEmpty()) {
            $this->error('Tidak ada tenant sama sekali. Cek koneksi database.');
            return self::FAILURE;
        }
        foreach ($tenants as $t) {
            $this->line("  [ID {$t->id}]  kode_tenant='{$t->kode_tenant}'  —  {$t->nama_pemda}");
        }

        $this->newLine();
        $tenantId = $this->ask('Masukkan ID tenant yang ingin dianalisis', $tenants->first()->id);
        $tenant   = Tenant::find($tenantId);
        if (!$tenant) {
            $this->error("Tenant ID {$tenantId} tidak ditemukan.");
            return self::FAILURE;
        }

        $tahun = tahun_siklus_aktif();
        $this->newLine();
        $this->info("Tenant      : {$tenant->nama_pemda}");
        $this->info("Tahun aktif : {$tahun}");
        $this->newLine();

        $this->info('=== Jumlah Usulan Per Tahun Siklus ===');
        $perTahun = Usulan::where('tenant_id', $tenant->id)
            ->select('tahun_siklus', DB::raw('count(*) as total'))
            ->groupBy('tahun_siklus')
            ->orderByDesc('tahun_siklus')
            ->get();
        if ($perTahun->isEmpty()) {
            $this->warn('  (Belum ada usulan sama sekali untuk tenant ini.)');
        } else {
            foreach ($perTahun as $r) {
                $mark = ((int) $r->tahun_siklus === (int) $tahun) ? '  ← TAHUN AKTIF' : '';
                $this->line("  Tahun {$r->tahun_siklus} : {$r->total} usulan{$mark}");
            }
        }

        $this->newLine();
        $this->info("=== Analisis Tahun Aktif ({$tahun}) ===");

        $total = Usulan::where('tenant_id', $tenant->id)
            ->where('tahun_siklus', $tahun)
            ->count();

        $berkoordinat = Usulan::where('tenant_id', $tenant->id)
            ->where('tahun_siklus', $tahun)
            ->where(function ($q) {
                $q->whereNotNull('lokasi_pekerjaan')
                  ->orWhereNotNull('lokasi_pelapor');
            })
            ->count();

        $this->line("  Total usulan (angka di KPI Dashboard Eksekutif) : {$total}");
        $this->line("  Punya koordinat (tampil di peta)                : {$berkoordinat}");
        $this->line("  TANPA koordinat (hilang dari peta)              : " . ($total - $berkoordinat));

        // Cek kemungkinan lain: usulan multi-tenant tidak sengaja?
        $lintasTenant = Usulan::where('tahun_siklus', $tahun)->count();
        if ($lintasTenant !== $total) {
            $this->newLine();
            $this->warn("  ⚠  Ada " . ($lintasTenant - $total) . " usulan tahun {$tahun} milik tenant LAIN.");
            $this->warn("     (Ini normal di multi-tenant; diabaikan saat filter tenant_id aktif.)");
        }

        $tanpa = Usulan::where('tenant_id', $tenant->id)
            ->where('tahun_siklus', $tahun)
            ->whereNull('lokasi_pekerjaan')
            ->whereNull('lokasi_pelapor')
            ->orderBy('created_at')
            ->get();

        if ($tanpa->isNotEmpty()) {
            $this->newLine();
            $this->warn('=== Daftar Usulan TANPA Koordinat ===');
            $rows = $tanpa->map(function ($u) {
                $status = $u->status instanceof \BackedEnum ? $u->status->value : (is_object($u->status) ? get_class($u->status) : ($u->status ?? '-'));
                $sumber = $u->sumber_usulan instanceof \BackedEnum ? $u->sumber_usulan->value : (is_object($u->sumber_usulan) ? get_class($u->sumber_usulan) : ($u->sumber_usulan ?? '-'));
                return [
                    $u->kode_ayo ?? '-',
                    \Illuminate\Support\Str::limit($u->nama_item_snapshot ?? $u->nama_item_manual ?? '(kosong)', 32),
                    $status,
                    $sumber,
                    optional($u->created_at)->format('d M Y H:i') ?? '-',
                    $u->id_wilayah ?? '-',
                ];
            })->all();
            $this->table(['Kode AYO', 'Item / Isu', 'Status', 'Sumber', 'Dibuat', 'ID Wilayah'], $rows);

            $this->newLine();
            $this->warn('Rekomendasi: usulan-usulan di atas perlu di-backfill koordinatnya ke centroid kelurahan');
            $this->warn('(atau diwajibkan isi pin lokasi ke depan) agar angka peta = angka KPI.');
        } else {
            $this->newLine();
            $this->info('  ✅ Semua usulan tahun aktif punya koordinat. Angka peta seharusnya cocok.');
            $this->info('     Kalau tetap beda, cek filter di halaman peta (tahun/kategori/wilayah).');
        }

        $this->newLine();
        $this->info('Selesai.');
        return self::SUCCESS;
    }
}