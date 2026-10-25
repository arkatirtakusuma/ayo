<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PertanyaanProgres extends Model
{
    use BelongsToTenant;

    protected $table = 'pertanyaan_progres';

    protected $fillable = [
        'id_usulan', 'id_user', 'nama_penanya', 'no_hp_penanya',
        'pertanyaan', 'diajukan_pada',
        'dijawab_oleh', 'jawaban', 'dijawab_pada',
    ];

    protected $casts = [
        'diajukan_pada' => 'datetime',
        'dijawab_pada' => 'datetime',
    ];

    public function usulan(): BelongsTo
    {
        return $this->belongsTo(Usulan::class, 'id_usulan');
    }

    public function penanya(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function penjawab(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dijawab_oleh');
    }
}