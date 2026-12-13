<?php

namespace App\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Kiracıya ait modellerin her sorgusuna "tenant_id = şu anki kiracı" ekler.
 * Kiracı belirlenmemişse sorgu çalışmaz, hata verir: unutulan bir kontrol
 * bütün kiracıların verisini döndürmek yerine gürültülü biçimde patlar.
 */
class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $builder->where(
            $model->qualifyColumn('tenant_id'),
            app(CurrentTenant::class)->require()->id,
        );
    }
}
