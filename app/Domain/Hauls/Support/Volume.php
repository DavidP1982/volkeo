<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Support;

/**
 * Cálculo del volumen de un acarreo sin errores de punto flotante.
 *
 * Trabaja en centésimas enteras: 14.00 m³ × 75.00 % = 10.50 m³. Redondea
 * a dos decimales, mitad hacia arriba.
 */
final class Volume
{
    /**
     * @param  string  $capacity  Capacidad con hasta 2 decimales, por ejemplo "14.00".
     * @param  string  $fillPercentage  Porcentaje con hasta 2 decimales, por ejemplo "75".
     * @return string Volumen con 2 decimales.
     */
    public static function of(string $capacity, string $fillPercentage): string
    {
        $capacityHundredths = self::toHundredths($capacity);
        $fillHundredths = self::toHundredths($fillPercentage);

        // centésimas de m³ = cap(centésimas) × llenado(centésimas de %) / 10 000
        $product = $capacityHundredths * $fillHundredths;
        $volume = intdiv($product + ($product >= 0 ? 5000 : -5000), 10000);

        return number_format($volume / 100, 2, '.', '');
    }

    private static function toHundredths(string $value): int
    {
        $negative = str_starts_with(trim($value), '-');
        [$whole, $fraction] = array_pad(explode('.', ltrim(trim($value), '-+'), 2), 2, '0');
        $fraction = substr(str_pad($fraction, 2, '0'), 0, 2);
        $hundredths = ((int) $whole) * 100 + (int) $fraction;

        return $negative ? -$hundredths : $hundredths;
    }
}
