<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Enums;

/**
 * Tipo de sitio (CAT-01): de dónde sale o a dónde llega el material.
 */
enum SiteType: string
{
    case Construction = 'construction';
    case Bank = 'bank';
    case Dump = 'dump';
    case Mine = 'mine';
    case Crusher = 'crusher';

    /**
     * Nombre para mostrar en la interfaz.
     */
    public function label(): string
    {
        return match ($this) {
            self::Construction => 'Obra',
            self::Bank => 'Banco de material',
            self::Dump => 'Tiro',
            self::Mine => 'Mina',
            self::Crusher => 'Quebradora',
        };
    }
}
