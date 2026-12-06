<?php

declare(strict_types=1);

namespace App\Domain\Capture\Enums;

/**
 * Estado de un dispositivo (CAP-05).
 *
 * pending -> active al canjear el código; cualquier estado -> revoked al
 * dar de baja. Generar un código nuevo regresa a pending y anula la llave.
 */
enum DeviceStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Revoked = 'revoked';

    /**
     * Nombre que ve el usuario.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Por vincular',
            self::Active => 'Vinculado',
            self::Revoked => 'Revocado',
        };
    }
}
