<?php

declare(strict_types=1);

namespace App\Domain\Tenants\Enums;

/**
 * Estatus comercial de un cliente de Volkeo.
 *
 * Determina si el cliente puede operar. Un cliente suspendido conserva todos
 * sus datos, pero no puede registrar acarreos nuevos.
 */
enum TenantStatus: string
{
    /** En periodo de prueba gratuita (COM-02). */
    case Trial = 'trial';

    /** Con plan activo y pagos al corriente. */
    case Active = 'active';

    /** Suspendido por falta de pago o por decisión de MASTER. */
    case Suspended = 'suspended';

    /**
     * Indica si el cliente puede operar normalmente.
     */
    public function canOperate(): bool
    {
        return $this !== self::Suspended;
    }
}
