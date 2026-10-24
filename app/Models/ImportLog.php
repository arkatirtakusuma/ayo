<?php

namespace App\Models;

use App\Enums\JenisImport;
use App\Enums\StatusImport;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportLog extends Model
{
    use BelongsToTenant;

    protected $table = 'import_log';

    protected $fillable = [
        'jenis_import', 'tahun_referensi', 'file_path', 'file_hash',
        'hasil_parse', 'ringkasan', 'status', 'catatan',
        'diimport_oleh', 'diimport_pada', 'committed_pada',
    ];

    protected $casts = [
        'jenis_import' => JenisImport::class,
        'status' => StatusImport::class,
        'hasil_parse' => 'array',
        'ringkasan' => 'array',
        'diimport_pada' => 'datetime',
        'committed_pada' => 'datetime',
    ];

    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diimport_oleh');
    }
}