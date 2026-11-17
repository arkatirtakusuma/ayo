<?php

namespace App\Models;

use App\Enums\MetodeVerifikasi;
use App\Enums\Role;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable, BelongsToTenant;

        protected $fillable = [
        'name', 'email', 'password',
        'nik', 'no_hp', 'alamat', 'rt', 'rw', 'verifikasi_identitas',
        'role', 'is_koordinator', 'id_wilayah', 'id_kampung', 'id_skpd', 'aktif', 'tenant_id',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'role' => Role::class,
        'is_koordinator' => 'boolean',
        'verifikasi_identitas' => MetodeVerifikasi::class,
        'aktif' => 'boolean',
    ];

    // ============================================================
    // RELASI
    // ============================================================

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'id_wilayah');
    }

    public function kampung(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'id_kampung');
    }

    public function skpd(): BelongsTo
    {
        return $this->belongsTo(Skpd::class, 'id_skpd');
    }

    /**
     * Cek apakah user ini Bappeda dan memiliki akses penuh (Koordinator)
     */
    public function isKoordinatorBappeda(): bool
    {
        return $this->role === \App\Enums\Role::BAPPEDA && $this->is_koordinator === true;
    }

    // ============================================================
    // HELPER
    // ============================================================

    public function isWarga(): bool
    {
        return $this->role === Role::WARGA;
    }

    public function isOperator(): bool
    {
        return $this->role?->isOperator() ?? false;
    }

    public function isBappeda(): bool
    {
        return $this->role === Role::BAPPEDA;
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::ADMIN;
    }

    public function hasRole(Role|string $role): bool
    {
        $target = $role instanceof Role ? $role : Role::from($role);
        return $this->role === $target;
    }

    public function hasAnyRole(array $roles): bool
    {
        foreach ($roles as $role) {
            if ($this->hasRole($role)) {
                return true;
            }
        }
        return false;
    }

    public function sudahVerifikasi(): bool
    {
        return $this->verifikasi_identitas?->sudahTerverifikasi() ?? false;
    }

    /**
     * Phase 4.6: Apakah user ini Super Admin SaaS (bukan Bappeda biasa)?
     * Berguna untuk cek akses di view/controller yang kompleks.
     */
    public function isSuperAdmin(): bool
    {
        return $this->role === \App\Enums\Role::ADMIN;
    }

    /**
     * Phase 4.6: Apakah user bisa mengakses role tertentu?
     * ADMIN bisa akses semua. Role lain hanya role-nya sendiri.
     */
    public function canActAs(\App\Enums\Role $targetRole): bool
    {
        return $this->isSuperAdmin() || $this->role === $targetRole;
    }

    /**
     * Relasi many-to-many ke tabel wilayah (hanya digunakan untuk Role BAPPEDA)
     */
    public function kelurahanDiampu(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Wilayah::class, 'bappeda_wilayah', 'user_id', 'id_wilayah')
                    ->withTimestamps();
    }
}