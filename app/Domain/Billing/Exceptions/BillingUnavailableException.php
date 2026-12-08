<?php

declare(strict_types=1);

namespace App\Domain\Billing\Exceptions;

use RuntimeException;
use Throwable;

/**
 * No se pudo abrir el pago (COM-03). El mensaje se muestra tal cual al usuario.
 */
final class BillingUnavailableException extends RuntimeException
{
    /**
     * Falla si el servidor no tiene la llave de Stripe.
     *
     * @throws self
     */
    public static function unlessConfigured(): void
    {
        $secret = config('cashier.secret');

        if (! is_string($secret) || $secret === '') {
            throw new self('El cobro en línea aún no está disponible. Escríbenos para contratar.');
        }
    }

    /**
     * Error de Stripe: el detalle va a la bitácora del servidor, no al usuario.
     */
    public static function stripe(Throwable $previous): self
    {
        report($previous);

        return new self('Stripe no respondió. Intenta de nuevo en unos minutos.', 0, $previous);
    }
}
