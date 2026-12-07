<?php

declare(strict_types=1);

use App\Domain\Settlements\Support\Decimal;

/*
| Aritmética exacta para importes (COR-01, regla 8).
*/

it('convierte texto decimal a enteros escalados y de regreso', function (): void {
    expect(Decimal::toScaled('85.5', 2))->toBe(8550)
        ->and(Decimal::toScaled('1.655', 2))->toBe(166)
        ->and(Decimal::toScaled('-0.505', 2))->toBe(-51)
        ->and(Decimal::toScaled('12', 3))->toBe(12000)
        ->and(Decimal::fromScaled(114750, 2))->toBe('1147.50')
        ->and(Decimal::fromScaled(-5, 2))->toBe('-0.05')
        ->and(Decimal::fromScaled(16500, 3))->toBe('16.500');
});

it('redondea medio hacia arriba al dividir', function (): void {
    expect(Decimal::divRound(5, 10))->toBe(1)
        ->and(Decimal::divRound(4, 10))->toBe(0)
        ->and(Decimal::divRound(-5, 10))->toBe(-1)
        ->and(Decimal::divRound(1234567, 1000))->toBe(1235);
});

it('rechaza texto que no es número', function (): void {
    Decimal::toScaled('1,000.00', 2);
})->throws(InvalidArgumentException::class);
