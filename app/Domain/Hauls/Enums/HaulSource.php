<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Enums;

/**
 * Por dónde entró el acarreo.
 */
enum HaulSource: string
{
    /** App del checador (CAP-01). */
    case App = 'app';

    /** Arco o poste autónomo (CAP-04). */
    case Arch = 'arch';

    /**
     * Nombre que ve el usuario.
     */
    public function label(): string
    {
        return match ($this) {
            self::App => 'App del checador',
            self::Arch => 'Arco',
        };
    }
}
