<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class WilayahBatas extends Model
{
    use BelongsToTenant;

    protected $table = 'wilayah_batas';

    protected $fillable = [
        'id_wilayah', 'versi', 'sumber', 'catatan', 'aktif',
    ];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    protected $hidden = ['geom'];

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'id_wilayah');
    }

    /**
     * Ambil geometri sebagai GeoJSON.
     */
    public function getGeoJson(): ?array
    {
        $row = DB::selectOne(
            'SELECT ST_AsGeoJSON(geom) AS geojson
             FROM wilayah_batas WHERE id = ?',
            [$this->id]
        );

        if (! $row || ! $row->geojson) {
            return null;
        }

        return json_decode($row->geojson, true);
    }

    /**
     * Set geometri dari GeoJSON. Otomatis cast ke geography MULTIPOLYGON.
     */
    public function setGeoJson(array $geojson): void
    {
        DB::statement(
            'UPDATE wilayah_batas
             SET geom = ST_GeomFromGeoJSON(?)::geography
             WHERE id = ?',
            [json_encode($geojson), $this->id]
        );

        $this->refresh();
    }

    /**
     * Hitung luas wilayah dalam m².
     */
    public function getLuasM2(): ?float
    {
        $row = DB::selectOne(
            'SELECT ST_Area(geom) AS luas FROM wilayah_batas WHERE id = ?',
            [$this->id]
        );

        return $row && $row->luas !== null ? (float) $row->luas : null;
    }
}