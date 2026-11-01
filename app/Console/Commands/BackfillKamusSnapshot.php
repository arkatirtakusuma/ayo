<?php

namespace App\Console\Commands;

use App\Enums\StatusKamusTahun;
use App\Models\ItemKamusUsulan;
use App\Models\KamusTahun;
use App\Models\Usulan;
use Illuminate\Console\Command;

class BackfillKamusSnapshot extends Command
{
    protected $signature   = 'ayo:backfill-kamus-snapshot {--force : Jalankan tanpa konfirmasi}';
    protected $description = 'Backfill kode_konsep, snapshot usulan, dan tabel kamus_tahun dari data lama';

    public function handle(): int
    {
        if (! $this->option('force')) {
            $this->warn('Perintah ini akan mengisi data di kolom baru. Backup database dulu!');
            if (! $this->confirm('Lanjutkan?')) {
                return self::FAILURE;
            }
        }

        $this->info('► 1. Backfill kode_konsep untuk item kamus...');
        $this->backfillKodeKonsep();

        $this->info('► 2. Backfill snapshot di tabel usulan...');
        $this->backfillSnapshotUsulan();

        $this->info('► 3. Backfill tabel kamus_tahun dari tahun yang sudah ada...');
        $this->backfillKamusTahun();

        $this->newLine();
        $this->info('✅ Selesai.');

        return self::SUCCESS;
    }

    protected function backfillKodeKonsep(): void
    {
        // Ambil semua item root (tidak punya induk), lintas tenant
        $roots = ItemKamusUsulan::withoutGlobalScopes()
            ->whereNull('id_item_induk')
            ->whereNull('kode_konsep')
            ->get();

        $count = 0;
        foreach ($roots as $root) {
            $kode = $root->generateKodeKonsep();
            $root->forceFill(['kode_konsep' => $kode])->save();
            $count++;

            // Propagate ke semua turunan
            $this->propagateKodeKonsep($root->id, $kode);
        }

        $this->line("   → {$count} item root diproses (beserta turunannya).");
    }

    protected function propagateKodeKonsep(int $indukId, string $kode): void
    {
        $children = ItemKamusUsulan::withoutGlobalScopes()
            ->where('id_item_induk', $indukId)
            ->get();

        foreach ($children as $child) {
            $child->forceFill(['kode_konsep' => $kode])->save();
            $this->propagateKodeKonsep($child->id, $kode);
        }
    }

    protected function backfillSnapshotUsulan(): void
    {
        $count = 0;
        Usulan::withoutGlobalScopes()
            ->whereNotNull('id_item_kamus')
            ->whereNull('nama_item_snapshot')
            ->chunkById(200, function ($usulans) use (&$count) {
                foreach ($usulans as $u) {
                    $item = ItemKamusUsulan::withoutGlobalScopes()->find($u->id_item_kamus);
                    if (! $item) {
                        continue;
                    }
                    $u->forceFill([
                        'nama_item_snapshot'        => $item->nama_item,
                        'harga_satuan_min_snapshot' => $item->harga_satuan_min,
                        'harga_satuan_max_snapshot' => $item->harga_satuan_max,
                        'satuan_snapshot'           => $item->satuan,
                        'kode_item_snapshot'        => $item->kode,
                    ])->save();
                    $count++;
                }
            });

        $this->line("   → {$count} usulan di-snapshot.");
    }

    protected function backfillKamusTahun(): void
    {
        // Kumpulkan semua (tenant_id, tahun_kamus) yang sudah punya item
        $pairs = ItemKamusUsulan::withoutGlobalScopes()
            ->select('tenant_id', 'tahun_kamus')
            ->distinct()
            ->get();

        $count = 0;
        foreach ($pairs as $pair) {
            $exists = KamusTahun::withoutGlobalScopes()
                ->where('tenant_id', $pair->tenant_id)
                ->where('tahun_kamus', $pair->tahun_kamus)
                ->exists();

            if (! $exists) {
                KamusTahun::withoutGlobalScopes()->create([
                    'tenant_id'    => $pair->tenant_id,
                    'tahun_kamus'  => $pair->tahun_kamus,
                    'status'       => StatusKamusTahun::OPEN->value,   // ← asumsi: tahun lama dianggap sudah dibuka
                    'dibuka_pada'  => now(),
                ]);
                $count++;
            }
        }

        $this->line("   → {$count} entri kamus_tahun dibuat (status OPEN default).");
    }
}