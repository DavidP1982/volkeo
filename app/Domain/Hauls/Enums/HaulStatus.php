<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Enums;

/**
 * Estado de revisión de un acarreo (ACA-03).
 */
enum HaulStatus: string
{
    /** Recién capturado, pendiente de revisar. */
    case Pending = 'pending';

    /** Revisado y aceptado; puede entrar a un corte. */
    case Validated = 'validated';

    /** Rechazado con motivo; no se paga. */
    case Rejected = 'rejected';

    /**
     * Nombre que ve el usuario.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Por validar',
            self::Validated => 'Validado',
            self::Rejected => 'Rechazado',
        };
    }
}
