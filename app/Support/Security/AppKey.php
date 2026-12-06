<?php

declare(strict_types=1);

namespace App\Support\Security;

use Illuminate\Support\Str;
use RuntimeException;

/**
 * Deriva llaves de propósito único a partir de APP_KEY.
 *
 * Cada uso (QR de camiones, códigos de vinculación...) tiene su propia llave
 * derivada con HKDF, así que una llave filtrada de un propósito no sirve para otro.
 */
final class AppKey
{
    /**
     * Devuelve 32 bytes derivados de APP_KEY para el propósito $purpose.
     *
     * @throws RuntimeException Si APP_KEY no está configurada.
     */
    public static function derive(string $purpose): string
    {
        $appKey = (string) config('app.key');

        if ($appKey === '') {
            throw new RuntimeException('APP_KEY no está configurada.');
        }

        if (Str::startsWith($appKey, 'base64:')) {
            $appKey = (string) base64_decode(Str::after($appKey, 'base64:'), true);
        }

        return hash_hkdf('sha256', $appKey, 32, $purpose);
    }
}
