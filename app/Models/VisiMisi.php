<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class VisiMisi extends Model
{
    use BelongsToTenant;

    protected $table = 'visi_misi';

    protected $fillable = [
        'tenant_id',
        'tahun_mulai',
        'tahun_akhir',
        'visi',
        'misi',
        'tujuan',
        'sasaran',
    ];

    public function kategoriItems()
    {
        return $this->hasMany(KategoriItem::class, 'id_visi_misi');
    }
}