<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Domain\Tenants\Models\Tenant;
use App\Support\Tenancy\Exceptions\MissingTenantException;
use App\Support\Tenancy\Exceptions\TenantMismatchException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Hace que un modelo pertenezca a un cliente (regla 1 de CLAUDE.md).
 *
 * - Agrega TenantScope: toda consulta se limita al cliente activo.
 * - Al crear, llena `tenant_id` con el cliente activo.
 * - Impide crear o mover un registro a otro cliente.
 *
 * La tabla del modelo debe tener la columna `tenant_id` con índice.
 *
 * @mixin Model
 */
trait BelongsToTenant
{
    /**
     * Registra el filtro y las validaciones del trait. Laravel lo llama al iniciar el modelo.
     */
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model): void {
            $activeTenantId = app(TenantContext::class)->id();

            if ($activeTenantId === null) {
                throw MissingTenantException::forModel($model::class);
            }

            $current = $model->getAttribute('tenant_id');

            if ($current === null) {
                $model->setAttribute('tenant_id', $activeTenantId);

                return;
            }

            if ((int) $current !== $activeTenantId) {
                throw TenantMismatchException::forModel($model::class);
            }
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty('tenant_id')) {
                throw TenantMismatchException::forModel($model::class);
            }
        });
    }

    /**
     * Cliente dueño del registro.
     *
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
