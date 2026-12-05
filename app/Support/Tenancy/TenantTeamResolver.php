<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Model;
use LogicException;
use Spatie\Permission\Contracts\PermissionsTeamResolver;

/**
 * Le dice a spatie/laravel-permission que el "team" activo es el cliente activo.
 *
 * Así los roles y permisos siempre se leen del cliente de TenantContext y no
 * hay un segundo lugar donde fijar el cliente que pudiera quedar desfasado.
 */
final class TenantTeamResolver implements PermissionsTeamResolver
{
    public function getPermissionsTeamId(): int|string|null
    {
        return app(TenantContext::class)->id();
    }

    /**
     * El cliente se fija con TenantContext, no aquí.
     *
     * Se acepta null porque el paquete lo envía al reiniciar el estado entre peticiones.
     *
     * @throws LogicException Si se intenta fijar un cliente por esta vía.
     */
    public function setPermissionsTeamId(int|string|Model|null $id): void
    {
        if ($id !== null) {
            throw new LogicException('Fija el cliente activo con TenantContext, no con setPermissionsTeamId().');
        }
    }
}
