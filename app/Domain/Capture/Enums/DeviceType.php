<?php

declare(strict_types=1);

namespace App\Domain\Capture\Enums;

/**
 * Tipo de dispositivo de captura (CAP-05).
 */
enum DeviceType: string
{
    /** Celular con la app del checador (CAP-01). */
    case App = 'app';

    /** Arco o poste autónomo con lector RFID y cámara (CAP-04). */
    case Arch = 'arch';

    /**
     * Nombre que ve el usuario.
     */
    public function label(): string
    {
        return match ($this) {
            self::App => 'App del checador',
            self::Arch => 'Arco o poste',
        };
    }
}
