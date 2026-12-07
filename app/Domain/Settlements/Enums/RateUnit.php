<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Enums;

/**
 * Cómo se cobra una tarifa (COR-01): por viaje, por m³, por tonelada o por km.
 */
enum RateUnit: string
{
    case Trip = 'trip';
    case CubicMeter = 'm3';
    case Tonne = 't';
    case Kilometer = 'km';

    /**
     * Nombre para mostrar.
     */
    public function label(): string
    {
        return match ($this) {
            self::Trip => 'Por viaje',
            self::CubicMeter => 'Por m³',
            self::Tonne => 'Por tonelada',
            self::Kilometer => 'Por km',
        };
    }

    /**
     * Sufijo corto para el precio, por ejemplo "$85.00 / m³".
     */
    public function short(): string
    {
        return match ($this) {
            self::Trip => 'viaje',
            self::CubicMeter => 'm³',
            self::Tonne => 't',
            self::Kilometer => 'km',
        };
    }
}
