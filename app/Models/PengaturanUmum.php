<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class PengaturanUmum extends Model
{
    use BelongsToTenant;

    protected $table = 'pengaturan_umum';

    protected $fillable = [
        'tenant_id',
        'nama_aplikasi',
        'logo_aplikasi_path',
        'logo_pemda_path',
        'aksara_jawa_path',
    ];

    // Helper untuk mendapatkan data (atau buat baru jika belum ada)
    public static function getData($tenantId)
    {
        return static::firstOrCreate(
            ['tenant_id' => $tenantId],
            ['nama_aplikasi' => 'AYO']
        );
    }
}