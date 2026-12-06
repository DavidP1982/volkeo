<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Exceptions;

use RuntimeException;

/**
 * El PDF pedido tendría demasiados renglones para generarse a tiempo.
 */
final class TooManyRowsException extends RuntimeException
{
    public static function forPdf(int $rows, int $limit): self
    {
        return new self("El PDF admite hasta {$limit} acarreos y el filtro tiene {$rows}. Acota las fechas o usa Excel.");
    }
}
