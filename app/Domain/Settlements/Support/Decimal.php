<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Support;

use InvalidArgumentException;

/**
 * Aritmética exacta con cantidades DECIMAL guardadas como texto (regla 8).
 *
 * Convierte "85.50" a enteros escalados (8550 con 2 decimales), multiplica
 * con enteros y redondea al final, medio hacia arriba. Así un importe nunca
 * arrastra errores de punto flotante.
 */
final class Decimal
{
    /**
     * Convierte un decimal en texto a entero con $scale decimales.
     *
     * @throws InvalidArgumentException Si el texto no es un número decimal.
     */
    public static function toScaled(string $value, int $scale): int
    {
        $value = trim($value);
        if (preg_match('/^([+-])?(\d+)(?:\.(\d+))?$/', $value, $match) !== 1) {
            throw new InvalidArgumentException("No es un número decimal: {$value}");
        }

        $digits = $match[3] ?? '';
        $kept = substr(str_pad($digits, $scale, '0'), 0, $scale);
        $scaled = (int) $match[2] * (10 ** $scale) + (int) ($kept === '' ? '0' : $kept);

        // Redondeo medio hacia arriba con el primer dígito que se descarta.
        if (strlen($digits) > $scale && (int) substr($digits, $scale, 1) >= 5) {
            $scaled++;
        }

        return $match[1] === '-' ? -$scaled : $scaled;
    }

    /**
     * Convierte un entero escalado a texto con $scale decimales.
     */
    public static function fromScaled(int $value, int $scale): string
    {
        $sign = $value < 0 ? '-' : '';
        $abs = abs($value);
        $factor = 10 ** $scale;
        $whole = intdiv($abs, $factor);

        if ($scale === 0) {
            return $sign.$whole;
        }

        return $sign.$whole.'.'.str_pad((string) ($abs % $factor), $scale, '0', STR_PAD_LEFT);
    }

    /**
     * Divide enteros redondeando medio hacia arriba (lejos de cero).
     */
    public static function divRound(int $numerator, int $denominator): int
    {
        $half = intdiv(abs($denominator), 2);
        $quotient = intdiv(abs($numerator) + $half, abs($denominator));

        return ($numerator < 0) !== ($denominator < 0) ? -$quotient : $quotient;
    }
}
