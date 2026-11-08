<?php

namespace App\Console\Commands;

use App\Models\KategoriItem;
use Illuminate\Console\Command;

class BackfillKategoriPeriode extends Command
{
    protected $signature = 'ayo:backfill-kategori-periode';
    protected $description = 'Isi periode_mulai & periode_akhir pada kategori berdasarkan VisiMisi yang di-tag';

    public function handle()
    {
        $this->info('Memulai backfill periode untuk kategori...');
        
        $kategoris = KategoriItem::whereNotNull('id_visi_misi')
            ->with('visiMisi.rootVisi')
            ->get();
            
        $bar = $this->output->createProgressBar($kategoris->count());
        $bar->start();
        
        $berhasil = 0;
        $gagal = 0;

        foreach ($kategoris as $kat) {
            if ($kat->visiMisi && $kat->visiMisi->rootVisi()) {
                $root = $kat->visiMisi->rootVisi();
                $kat->update([
                    'periode_mulai' => $root->tahun_mulai,
                    'periode_akhir' => $root->tahun_akhir,
                ]);
                $berhasil++;
            } else {
                $gagal++;
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("Selesai: {$berhasil} berhasil di-backfill, {$gagal} gagal (data tidak valid).");
    }
}