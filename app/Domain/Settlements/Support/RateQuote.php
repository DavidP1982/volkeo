<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Support;

use App\Domain\Settlements\Models\Rate;

/**
 * Tarifa que le toca a un acarreo y su importe (COR-01).
 *
 * Si la tarifa existe pero no se puede calcular (por ejemplo, tarifa por
 * tonelada y el material no tiene densidad), $quantity y $amount son nulos
 * y $problem dice por qué.
 */
final readonly class RateQuote
{
    /**
     * @param  Rate  $rate  Tarifa aplicada.
     * @param  string|null  $quantity  Unidades cobradas, 3 decimales (viajes, m³, t o km).
     * @param  string|null  $amount  Importe en pesos, 2 decimales.
     * @param  string|null  $problem  Motivo por el que no se pudo calcular.
     */
    public function __construct(
        public Rate $rate,
        public ?string $quantity,
        public ?string $amount,
        public ?string $problem = null,
    ) {}
}
