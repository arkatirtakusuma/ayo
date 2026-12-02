<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SektoralKategoriMapping extends Model
{
    use BelongsToTenant;

    protected $table = 'sektoral_kategori_mapping';

    protected $fillable = [
        'tenant_id', 'tahun_kamus', 'id_kategori_item',
        'sektoral_dataset_id', 'relevansi', 'catatan', 'dibuat_oleh',
    ];

    protected $casts = [
        'relevansi' => 'integer',
        'tahun_kamus' => 'integer',
    ];

    public function kategoriItem(): BelongsTo
    {
        return $this->belongsTo(KategoriItem::class, 'id_kategori_item');
    }

    public function dataset(): BelongsTo
    {
        return $this->belongsTo(SektoralDataset::class, 'sektoral_dataset_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}