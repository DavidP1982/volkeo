<?php

declare(strict_types=1);

namespace App\Domain\Capture\Support;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/**
 * Firma de las peticiones de la API de dispositivos (CAP-05).
 *
 * Cada petición lleva X-Device-Id, X-Timestamp (segundos Unix) y
 * X-Signature = hex(HMAC-SHA256(llave, texto)), donde el texto es:
 *
 *     <X-Timestamp>\n<MÉTODO>\n<ruta>\n<sha256 hex del cuerpo>
 *
 * Ejemplo de ruta: /api/device/v1/config. Con cuerpo vacío se usa el
 * sha256 de la cadena vacía.
 *
 * El arco (CAP-04) manda multipart y firma, como acordó la fase 0:
 *
 *     <X-Timestamp>\n<campo d>\n<sha256 hex de la foto>
 *
 * Ver docs/dispositivos.md.
 */
final class DeviceSignature
{
    /** Diferencia máxima, en segundos, entre el reloj del dispositivo y el del servidor. */
    public const int MAX_CLOCK_SKEW = 300;

    public const string SCHEME_DEFAULT = 'default';

    public const string SCHEME_ARCH = 'arch';

    /**
     * Texto que se firma para esta petición.
     *
     * @param  string  $scheme  SCHEME_DEFAULT o SCHEME_ARCH.
     */
    public static function canonical(Request $request, string $timestamp, string $scheme = self::SCHEME_DEFAULT): string
    {
        if ($scheme === self::SCHEME_ARCH) {
            $photo = $request->file('foto');
            $photoPath = $photo instanceof UploadedFile ? $photo->getRealPath() : false;
            $data = $request->input('d');

            return implode("\n", [
                $timestamp,
                is_string($data) ? $data : '',
                $photoPath === false ? hash('sha256', '') : (string) hash_file('sha256', $photoPath),
            ]);
        }

        return implode("\n", [
            $timestamp,
            strtoupper($request->getMethod()),
            $request->getPathInfo(),
            hash('sha256', (string) $request->getContent()),
        ]);
    }

    /**
     * Calcula la firma de $canonical con la llave del dispositivo.
     */
    public static function sign(string $key, string $canonical): string
    {
        return hash_hmac('sha256', $canonical, $key);
    }

    /**
     * Compara en tiempo constante la firma recibida con la esperada.
     */
    public static function matches(string $key, string $canonical, string $signature): bool
    {
        return hash_equals(self::sign($key, $canonical), strtolower($signature));
    }

    /**
     * Indica si la marca de tiempo está dentro de la tolerancia del reloj.
     */
    public static function isFresh(string $timestamp): bool
    {
        if (! ctype_digit($timestamp)) {
            return false;
        }

        return abs(now()->getTimestamp() - (int) $timestamp) <= self::MAX_CLOCK_SKEW;
    }
}
