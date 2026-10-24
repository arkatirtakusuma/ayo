<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KamusRegulasi extends Model
{
    use BelongsToTenant;

    protected $table = 'kamus_regulasi';

    protected $fillable = ['id_item', 'jenis', 'nomor', 'tahun', 'tentang', 'keterangan'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(ItemKamusUsulan::class, 'id_item');
    }
}