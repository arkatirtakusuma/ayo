<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsulanTerkait extends Model
{
    use BelongsToTenant;

    protected $table = 'usulan_terkait';

    protected $fillable = [
        'id_usulan_a', 'id_usulan_b', 'jenis',
        'skor_teks', 'skor_spasial', 'skor_gabungan', 'jarak_meter',
        'ditandai_oleh', 'ditandai_pada', 'catatan',
    ];

    protected $casts = [
        'skor_teks' => 'decimal:4',
        'skor_spasial' => 'decimal:4',
        'skor_gabungan' => 'decimal:4',
        'jarak_meter' => 'decimal:2',
        'ditandai_pada' => 'datetime',
    ];

    public function usulanA(): BelongsTo
    {
        return $this->belongsTo(Usulan::class, 'id_usulan_a');
    }

    public function usulanB(): BelongsTo
    {
        return $this->belongsTo(Usulan::class, 'id_usulan_b');
    }

    public function penanda(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditandai_oleh');
    }
}