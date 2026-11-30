<?php

namespace App\Observers;

use App\Models\Usulan;
use App\Models\ItemKamusUsulan;

class UsulanObserver
{
    /**
     * Handle the Usulan "saving" event.
     * Memastikan kategori usulan SELALU sinkron dengan kategori kamus.
     */
    public function saving(Usulan $usulan): void
    {
        // Jika usulan menggunakan item kamus, paksa kategorinya sama dengan kamus
        if (!empty($usulan->id_item_kamus)) {
            $kamus = ItemKamusUsulan::find($usulan->id_item_kamus);
            if ($kamus) {
                // Paksa id_kategori_item mengikuti id_kategori_item dari kamus
                $usulan->id_kategori_item = $kamus->id_kategori_item;
            }
        }
    }
}