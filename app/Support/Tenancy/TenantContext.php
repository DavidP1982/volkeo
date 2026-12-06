<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Domain\Tenants\Models\Tenant;
use Closure;

/**
 * Guarda el cliente activo durante una petición, un trabajo en cola o un comando.
 *
 * Se registra como servicio "scoped": Laravel crea uno nuevo por petición y
 * por trabajo en cola, así que el cliente de una petición nunca se filtra a otra.
 *
 * Quién lo fija:
 * - Panel web: el middleware IdentifyTenant, con el cliente del usuario.
 * - API externa: el token del cliente (fase 5).
 * - API de dispositivos: el dispositivo que firma (fase 2).
 * - Trabajos y comandos: llamando a run() explícitamente.
 *
 * Sin cliente activo, el filtro de TenantScope no devuelve ningún registro.
 */
final class TenantContext
{
    private ?Tenant $tenant = null;

    /**
     * Fija el cliente activo.
     */
    public function set(Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    /**
     * Quita el cliente activo.
     */
    public function forget(): void
    {
        $this->tenant = null;
    }

    /**
     * Indica si hay un cliente activo.
     */
    public function has(): bool
    {
        return $this->tenant !== null;
    }

    /**
     * Devuelve el cliente activo o null si no hay ninguno.
     */
    public function get(): ?Tenant
    {
        return $this->tenant;
    }

    /**
     * Devuelve el id del cliente activo o null si no hay ninguno.
     */
    public function id(): ?int
    {
        return $this->tenant?->id;
    }

    /**
     * Ejecuta una función con un cliente activo y restaura el anterior al terminar.
     *
     * Úsalo en trabajos en cola, comandos y pruebas.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function run(Tenant $tenant, Closure $callback): mixed
    {
        $previous = $this->tenant;
        $this->tenant = $tenant;

        try {
            return $callback();
        } finally {
            $this->tenant = $previous;
        }
    }
}
