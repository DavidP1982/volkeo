<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Enums;

/**
 * Sentido del paso del camión por el punto de control.
 */
enum HaulDirection: string
{
    case Entry = 'entry';
    case Exit = 'exit';

    /**
     * Nombre que ve el usuario.
     */
    public function label(): string
    {
        return match ($this) {
            self::Entry => 'Entrada',
            self::Exit => 'Salida',
        };
    }
}
