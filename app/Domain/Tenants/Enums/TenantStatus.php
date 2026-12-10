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
     * Nombre que ve el usuario.
     */
    public function label(): string
    {
        return match ($this) {
            self::Trial => 'Prueba',
            self::Active => 'Activo',
            self::Suspended => 'Suspendido',
        };
    }

    /**
     * Clases de la etiqueta de color en listas.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Trial => 'bg-brand/20 text-ink',
            self::Active => 'bg-ok/10 text-ok',
            self::Suspended => 'bg-danger/10 text-danger',
        };
    }

    /**
     * Indica si el cliente puede operar normalmente.
     */
    public function canOperate(): bool
    {
        return $this !== self::Suspended;
    }
}
