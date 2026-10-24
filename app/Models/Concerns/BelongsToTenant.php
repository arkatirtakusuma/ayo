<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        // Auto-scope ke tenant aktif (hanya jika tenant ter-bind)
        static::addGlobalScope('tenant', function (Builder $query) {
            if (app()->bound('tenant')) {
                $query->where(
                    $query->getModel()->getTable() . '.tenant_id',
                    app('tenant')->id
                );
            }
        });

        // Auto-fill tenant_id saat create
        static::creating(function ($model) {
            if ($model->tenant_id) {
                return;
            }
            if (app()->bound('tenant')) {
                $model->tenant_id = app('tenant')->id;
            } elseif (! app()->runningInConsole()) {
                throw new \RuntimeException('Tidak bisa menyimpan data tanpa tenant aktif.');
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}