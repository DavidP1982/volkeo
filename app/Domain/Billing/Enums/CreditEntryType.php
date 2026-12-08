<?php

declare(strict_types=1);

namespace App\Domain\Billing\Enums;

/**
 * Tipo de movimiento de créditos (COM-03).
 */
enum CreditEntryType: string
{
    /** Compra de un paquete, confirmada por Stripe. */
    case Purchase = 'purchase';

    /** Un acarreo registrado fuera de lo incluido en el plan. */
    case Consumption = 'consumption';

    /** Devolución de un crédito porque el acarreo se rechazó. */
    case Refund = 'refund';

    /** Ajuste manual de la plataforma, con motivo (tarifa especial, cortesía). */
    case Adjustment = 'adjustment';

    /**
     * Nombre que ve el usuario.
     */
    public function label(): string
    {
        return match ($this) {
            self::Purchase => 'Compra',
            self::Consumption => 'Acarreo',
            self::Refund => 'Devolución',
            self::Adjustment => 'Ajuste',
        };
    }
}
