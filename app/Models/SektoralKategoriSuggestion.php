<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SektoralKategoriSuggestion extends Model
{
    use BelongsToTenant;

    protected $table = 'sektoral_kategori_suggestion';

    public $timestamps = false;

    protected $fillable = [
        'tenant_id', 'tahun_kamus', 'id_kategori_item', 'sektoral_dataset_id',
        'relevansi', 'ai_alasan', 'status_approval',
        'created_at', 'reviewed_at', 'reviewed_by',
    ];

    protected $casts = [
        'relevansi' => 'integer',
        'tahun_kamus' => 'integer',
        'created_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public function kategoriItem(): BelongsTo
    {
        return $this->belongsTo(KategoriItem::class, 'id_kategori_item');
    }

    public function dataset(): BelongsTo
    {
        return $this->belongsTo(SektoralDataset::class, 'sektoral_dataset_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}