<?php

namespace App\Models;

use App\Enums\StatusVerifikasiBukti;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuktiDukung extends Model
{
    use BelongsToTenant;

    protected $table = 'bukti_dukung';

    protected $fillable = [
        'id_penerusan', 'versi', 'jenis_file', 'path', 'keterangan',
        'uploaded_by', 'uploaded_at',
        'status_verifikasi', 'catatan_verifikasi',
    ];

    protected $casts = [
        'status_verifikasi' => StatusVerifikasiBukti::class,
        'uploaded_at' => 'datetime',
    ];

    public function penerusan(): BelongsTo
    {
        return $this->belongsTo(PenerusanSkpd::class, 'id_penerusan');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}