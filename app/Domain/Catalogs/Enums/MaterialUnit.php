<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Enums;

/**
 * Unidad en la que se mide un material (CAT-05).
 */
enum MaterialUnit: string
{
    case CubicMeters = 'm3';
    case Tonnes = 't';

    /**
     * Nombre para mostrar en la interfaz.
     */
    public function label(): string
    {
        return match ($this) {
            self::CubicMeters => 'Metros cúbicos (m³)',
            self::Tonnes => 'Toneladas (t)',
        };
    }

    /**
     * Abreviatura para tablas y reportes.
     */
    public function short(): string
    {
        return match ($this) {
            self::CubicMeters => 'm³',
            self::Tonnes => 't',
        };
    }
}
