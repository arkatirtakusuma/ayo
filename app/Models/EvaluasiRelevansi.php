<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class EvaluasiRelevansi extends Model
{
    use BelongsToTenant;

    protected $table = 'evaluasi_relevansi';

    protected $fillable = [
        'tenant_id',
        'id_usulan',
        'id_konsep_kelurahan',
        'skor_relevansi',
        'kategori',
    ];

    public function usulan()
    {
        return $this->belongsTo(Usulan::class, 'id_usulan');
    }

    public function konsepKelurahan()
    {
        return $this->belongsTo(KonsepKelurahan::class, 'id_konsep_kelurahan');
    }
}