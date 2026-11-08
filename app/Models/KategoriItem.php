<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriItem extends Model
{
    use BelongsToTenant;

    protected $table = 'kategori_item';

    protected $fillable = [
        'tahun_kamus', 'id_sub_kegiatan', 'kode_kategori',
        'nama_kategori', 'id_kategori_induk', 'status_perubahan', 'aktif',
        'id_visi_misi',
    ];

    protected $casts = ['aktif' => 'boolean'];

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class, 'id_sub_kegiatan');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ItemKamusUsulan::class, 'id_kategori_item');
    }

    public function induk(): BelongsTo
    {
        return $this->belongsTo(KategoriItem::class, 'id_kategori_induk');
    }

    public function visiMisi()
    {
        return $this->belongsTo(VisiMisi::class, 'id_visi_misi');
    }

    /**
     * Relasi Many-to-Many ke VisiMisi (Sasaran Sekunder).
     */
    public function sasaranSekunder()
    {
        return $this->belongsToMany(VisiMisi::class, 'kategori_sasaran_sekunder', 'kategori_item_id', 'visi_misi_id')
                    ->withTimestamps();
    }
}