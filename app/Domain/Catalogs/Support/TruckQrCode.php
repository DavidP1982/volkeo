<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Support;

use App\Domain\Catalogs\Models\Truck;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * QR firmado de un camión (CAT-04).
 *
 * El contenido es "VK1.<cliente>.<camión>.<versión>.<firma>". La firma es un
 * HMAC-SHA256 con una llave derivada de APP_KEY, así que nadie puede fabricar
 * un QR válido sin la llave del servidor. Cambiar la versión invalida los QR
 * impresos antes.
 */
final class TruckQrCode
{
    private const string PREFIX = 'VK1';

    /**
     * Texto que va dentro del QR.
     */
    public function payload(Truck $truck): string
    {
        $body = implode('.', [self::PREFIX, $truck->tenant_id, $truck->id, $truck->qr_version]);

        return $body.'.'.$this->sign($body);
    }

    /**
     * Valida un QR leído en campo.
     *
     * @return array{tenant_id: int, truck_id: int, version: int}|null Nulo si el formato o la firma no son válidos.
     */
    public function parse(string $payload): ?array
    {
        $parts = explode('.', trim($payload));

        if (count($parts) !== 5 || $parts[0] !== self::PREFIX) {
            return null;
        }

        [, $tenantId, $truckId, $version, $signature] = $parts;

        if (! ctype_digit($tenantId) || ! ctype_digit($truckId) || ! ctype_digit($version)) {
            return null;
        }

        $expected = $this->sign(implode('.', [self::PREFIX, $tenantId, $truckId, $version]));

        if (! hash_equals($expected, $signature)) {
            return null;
        }

        return ['tenant_id' => (int) $tenantId, 'truck_id' => (int) $truckId, 'version' => (int) $version];
    }

    /**
     * Imagen SVG del QR para imprimir.
     */
    public function svg(Truck $truck, int $size = 320): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 2), new SvgImageBackEnd));

        return $writer->writeString($this->payload($truck));
    }

    private function sign(string $body): string
    {
        $mac = hash_hmac('sha256', $body, $this->key(), true);

        return rtrim(strtr(base64_encode(substr($mac, 0, 16)), '+/', '-_'), '=');
    }

    private function key(): string
    {
        $appKey = (string) config('app.key');

        if ($appKey === '') {
            throw new RuntimeException('APP_KEY no está configurada.');
        }

        if (Str::startsWith($appKey, 'base64:')) {
            $appKey = (string) base64_decode(Str::after($appKey, 'base64:'), true);
        }

        return hash_hkdf('sha256', $appKey, 32, 'volkeo-truck-qr');
    }
}
