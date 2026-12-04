<?php

namespace App\Traits;

use App\Models\Kelurahan;
use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToKelurahan
{
    /**
     * Mendaftarkan global scope dan auto-assignment kelurahan_id saat create.
     */
    public static function bootBelongsToKelurahan(): void
    {
        static::addGlobalScope('kelurahan', function (Builder $builder): void {
            $tenantId = app(TenantContext::class)->id();
            if ($tenantId !== null) {
                $builder->where($builder->qualifyColumn('kelurahan_id'), $tenantId);
            }
        });

        static::creating(function (Model $model): void {
            if (empty($model->kelurahan_id)) {
                $tenantId = app(TenantContext::class)->id();
                if ($tenantId !== null) {
                    $model->kelurahan_id = $tenantId;
                }
            }
        });
    }

    /**
     * Relasi ke entitas kelurahan pemilik data.
     */
    public function kelurahan(): BelongsTo
    {
        return $this->belongsTo(Kelurahan::class);
    }
}
