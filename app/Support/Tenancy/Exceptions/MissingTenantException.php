<?php

declare(strict_types=1);

namespace App\Support\Tenancy\Exceptions;

use LogicException;

/**
 * Se intentó crear un registro de un cliente sin cliente activo.
 *
 * Indica un error de programación: el código que crea el registro debe
 * ejecutarse dentro de TenantContext::run() o de una petición identificada.
 */
final class MissingTenantException extends LogicException
{
    public static function forModel(string $model): self
    {
        return new self("No hay cliente activo para crear un registro de {$model}.");
    }
}
