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
        'parent_id',
        'level',
        'kode',
        'nama',
        'definisi_operasional',
        'keywords',
    ];

    public function parent()
    {
        return $this->belongsTo(VisiMisi::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(VisiMisi::class, 'parent_id');
    }

    public function kategoriItems()
    {
        return $this->hasMany(KategoriItem::class, 'id_visi_misi');
    }

    public function getFullPathAttribute()
    {
        $path = ($this->kode ? $this->kode . ' ' : '') . $this->nama;

        if ($this->parent) {
            // Menggunakan pemisah | agar rapi di dropdown
            return $this->parent->full_path . ' | ' . $path;
        }

        return $path;
    }

    /**
     * Telusuri ke atas sampai dapat root (level VISI).
     * Guard max 10 level mencegah infinite loop kalau data parent_id korup.
     *
     * Dipakai di:
     * - AdminKategoriController::store() / update() — untuk auto-fill periode kategori
     * - BackfillKategoriPeriode command — untuk isi periode_mulai/akhir kategori lama
     * - DashboardEksekutifController — analisis perbandingan periode
     */
    public function rootVisi(): ?self
    {
        $node = $this;
        $guard = 0;

        while ($node->parent_id && $guard < 10) {
            $node = $node->parent;
            $guard++;

            if (! $node) {
                return null;
            }
        }

        return $node;
    }

     /**
     * Relasi Many-to-Many untuk Induk (Parent).
     */
    public function parents()
    {
        return $this->belongsToMany(VisiMisi::class, 'visi_misi_parents', 'child_id', 'parent_id')
                    ->withTimestamps();
    }

    /**
     * Relasi Many-to-Many untuk Anak (Children).
     */
    public function manyChildren()
    {
        return $this->belongsToMany(VisiMisi::class, 'visi_misi_parents', 'parent_id', 'child_id')
                    ->withTimestamps();
    }

    public function aiUsulans()
    {
        return $this->hasMany(\App\Models\Usulan::class, 'ai_sasaran_id');
    }

    public function kelurahans()
    { 
        return $this->hasMany(KonsepKelurahan::class, 'ai_sasaran_id');
    }
}