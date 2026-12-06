<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Exceptions;

use RuntimeException;

/**
 * El acarreo está dentro de un corte y ya no puede cambiar (regla 6).
 */
final class HaulLockedException extends RuntimeException
{
    public static function inSettlement(): self
    {
        return new self('El acarreo ya está en un corte y no se puede modificar.');
    }
}
