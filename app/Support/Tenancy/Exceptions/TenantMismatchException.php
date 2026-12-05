<?php

declare(strict_types=1);

namespace App\Support\Tenancy\Exceptions;

use LogicException;

/**
 * Se intentó guardar un registro con un cliente distinto del cliente activo.
 */
final class TenantMismatchException extends LogicException
{
    public static function forModel(string $model): self
    {
        return new self("El registro de {$model} pertenece a otro cliente.");
    }
}
