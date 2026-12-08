<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Data;

/**
 * Indicadores del panel para un periodo (PAN-01).
 *
 * Volúmenes e importes en texto decimal (regla 8). Los importes son nulos
 * cuando el usuario no ve tarifas.
 */
final readonly class PanelSummary
{
    public function __construct(
        public int $trips,
        public int $validated,
        public int $pending,
        public string $volume,
        public string $tonnes,
        public int $activeTrucks,
        public ?string $toSettle,
        public int $withoutRate,
        public ?string $inOpenSettlements,
    ) {}
}
