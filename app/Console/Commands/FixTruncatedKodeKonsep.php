<?php

namespace App\Console\Commands;

use App\Models\ItemKamusUsulan;
use Illuminate\Console\Command;

class FixTruncatedKodeKonsep extends Command
{
    protected $signature   = 'ayo:fix-truncated-kode-konsep {--force : Jalankan tanpa konfirmasi}';
    protected $description = 'Rebuild kode_konsep dari nama_item untuk memperbaiki data yang terpotong di 45 karakter';

    public function handle(): int
    {
        if (! $this->option('force')) {
            $this->warn('Perintah ini akan mengubah semua kode_konsep berdasarkan nama_item root.');
            $this->warn('Backup database dulu!');
            if (! $this->confirm('Lanjutkan?')) {
                return self::FAILURE;
            }
        }

        $roots = ItemKamusUsulan::withoutGlobalScopes()
            ->whereNull('id_item_induk')
            ->orderBy('id')
            ->get();

        $this->info("► Memproses " . $roots->count() . " root item...");

        $fixed   = 0;
        $skipped = 0;

        foreach ($roots as $root) {
            $oldKode = $root->kode_konsep;

            $newBase = strtoupper(\Illuminate\Support\Str::slug($root->nama_item, '_'));
            if ($newBase === '') {
                $newBase = 'ITEM_' . $root->id;
            }

            // Cek collision dengan grup lain
            $counter = 1;
            $newKode = $newBase;
            while (
                ItemKamusUsulan::withoutGlobalScopes()
                    ->where('tenant_id', $root->tenant_id)
                    ->where('kode_konsep', $newKode)
                    ->when($oldKode, fn ($q) => $q->where('kode_konsep', '!=', $oldKode))
                    ->exists()
            ) {
                $newKode = $newBase . '_' . (++$counter);
            }

            if ($newKode === $oldKode) {
                $skipped++;
                continue;
            }

            // Kumpulkan semua item dalam grup (kode_konsep sama dengan root)
            $ids = ItemKamusUsulan::withoutGlobalScopes()
                ->where('tenant_id', $root->tenant_id)
                ->where('kode_konsep', $oldKode ?? '')
                ->pluck('id')
                ->all();

            if (empty($ids)) {
                $ids = [$root->id];
            }

            ItemKamusUsulan::withoutGlobalScopes()
                ->whereIn('id', $ids)
                ->update(['kode_konsep' => $newKode]);

            $this->line("   → {$oldKode}  ⇒  {$newKode}  (" . count($ids) . " item)");
            $fixed++;
        }

        // Handle orphan (id_item_induk != null tapi kode_konsep null)
        $orphans = ItemKamusUsulan::withoutGlobalScopes()
            ->whereNull('kode_konsep')
            ->whereNotNull('id_item_induk')
            ->get();

        foreach ($orphans as $o) {
            $base = strtoupper(\Illuminate\Support\Str::slug($o->nama_item, '_')) ?: ('ITEM_' . $o->id);

            $counter = 1;
            $kode = $base;
            while (ItemKamusUsulan::withoutGlobalScopes()
                ->where('tenant_id', $o->tenant_id)
                ->where('kode_konsep', $kode)
                ->where('id', '!=', $o->id)
                ->exists()
            ) {
                $kode = $base . '_' . (++$counter);
            }

            $o->forceFill(['kode_konsep' => $kode])->save();
            $this->line("   → Orphan ID {$o->id}: ⇒ {$kode}");
            $fixed++;
        }

        $this->newLine();
        $this->info("✅ Selesai. Diperbaiki: {$fixed} grup · Dilewati (sudah benar): {$skipped}");

        return self::SUCCESS;
    }
}