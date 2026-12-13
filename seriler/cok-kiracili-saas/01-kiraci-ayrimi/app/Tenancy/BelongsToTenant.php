<?php

namespace App\Tenancy;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Kiracıya ait bir modele eklenir:
 *  - okurken yalnızca şu anki kiracının kayıtları gelir,
 *  - yeni kayıtta tenant_id kendiliğinden dolar,
 *  - başka bir kiracının adına kayıt açılamaz.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model) {
            $current = app(CurrentTenant::class)->require();

            if ($model->tenant_id === null) {
                $model->tenant_id = $current->id;
            } elseif ((int) $model->tenant_id !== $current->id) {
                throw new LogicException('Başka bir kiracı adına kayıt açılamaz.');
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
