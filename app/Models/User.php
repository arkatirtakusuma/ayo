<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable, BelongsToTenant;

    protected $fillable = [
        'name', 'email', 'password', 'nik', 'no_hp',
        'verifikasi_identitas', 'role', 'id_wilayah', 'id_skpd', 'aktif',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'aktif' => 'boolean',
    ];

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'id_wilayah');
    }

    public function skpd(): BelongsTo
    {
        return $this->belongsTo(Skpd::class, 'id_skpd');
    }
}