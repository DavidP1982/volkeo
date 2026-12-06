<?php

declare(strict_types=1);

namespace App\Domain\Capture\Support;

use App\Support\Security\AppKey;

/**
 * Código de vinculación de un dispositivo (CAP-05).
 *
 * Ocho caracteres sin letras ni números que se confundan (sin 0/O, 1/I/L),
 * mostrados como "K7QF-3MZP" para dictarlos o teclearlos en campo. En la base
 * de datos solo se guarda su HMAC: quien lea la base no puede vincular un
 * dispositivo.
 */
final class PairingCode
{
    private const string ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    private const int LENGTH = 8;

    /** Horas que dura un código sin canjear. */
    public const int VALID_HOURS = 24;

    /**
     * Genera un código nuevo con formato "XXXX-XXXX".
     */
    public static function generate(): string
    {
        $max = strlen(self::ALPHABET) - 1;
        $code = '';

        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, $max)];
        }

        return substr($code, 0, 4).'-'.substr($code, 4);
    }

    /**
     * Huella del código para guardarla y buscarla. Ignora guiones, espacios y mayúsculas.
     */
    public static function hash(string $code): string
    {
        $normalized = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $code));

        return hash_hmac('sha256', $normalized, AppKey::derive('volkeo-device-pairing'));
    }
}
