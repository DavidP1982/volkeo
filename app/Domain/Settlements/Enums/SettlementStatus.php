<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Enums;

/**
 * Estatus de un corte (COR-02, COR-03).
 *
 * Borrador → revisado → autorizado → pagado. Un corte cancelado libera sus
 * acarreos para que entren en otro corte.
 */
enum SettlementStatus: string
{
    case Draft = 'draft';
    case Reviewed = 'reviewed';
    case Authorized = 'authorized';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    /**
     * Nombre que ve el usuario.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Reviewed => 'Revisado',
            self::Authorized => 'Autorizado',
            self::Paid => 'Pagado',
            self::Cancelled => 'Cancelado',
        };
    }

    /**
     * Clases de Tailwind de la etiqueta de estatus.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-surface text-ink ring-1 ring-line',
            self::Reviewed => 'bg-warn/15 text-ink',
            self::Authorized => 'bg-brand/20 text-brand-ink',
            self::Paid => 'bg-ok/15 text-ok',
            self::Cancelled => 'bg-danger/10 text-danger',
        };
    }
}
