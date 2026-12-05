<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Filtro global que limita toda consulta al cliente activo.
 *
 * Falla cerrado: si no hay cliente activo, la consulta no devuelve nada.
 * Es preferible una pantalla vacía a mostrar datos de otro cliente.
 *
 * @implements Scope<Model>
 */
final class TenantScope implements Scope
{
    /**
     * Agrega la condición `tenant_id = <cliente activo>` a la consulta.
     *
     * @param  Builder<covariant Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $tenantId = app(TenantContext::class)->id();

        if ($tenantId === null) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($model->qualifyColumn('tenant_id'), $tenantId);
    }
}
