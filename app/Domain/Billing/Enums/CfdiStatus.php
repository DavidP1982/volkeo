<?php

declare(strict_types=1);

namespace App\Domain\Billing\Enums;

/**
 * Estado de timbrado de un CFDI (COM-05).
 */
enum CfdiStatus: string
{
    /** Pago confirmado; falta timbrar (por ejemplo, faltan datos fiscales). */
    case Pending = 'pending';

    /** Timbrado en Facturama; tiene UUID del SAT. */
    case Issued = 'issued';

    /** Facturama lo rechazó; el motivo queda en `error`. */
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Por timbrar',
            self::Issued => 'Timbrada',
            self::Failed => 'Con error',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-brand/20 text-ink',
            self::Issued => 'bg-ok/10 text-ok',
            self::Failed => 'bg-danger/10 text-danger',
        };
    }
}
