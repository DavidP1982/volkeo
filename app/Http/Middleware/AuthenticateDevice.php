<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Capture\Models\Device;
use App\Domain\Capture\Support\DeviceDirectory;
use App\Domain\Capture\Support\DeviceSignature;
use App\Domain\Tenants\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autentica la API de dispositivos con la firma HMAC de cada petición (CAP-05).
 *
 * 1. Con X-Device-Id deduce el cliente y lo fija como cliente activo.
 * 2. Carga el dispositivo (ya con el global scope) y exige que esté vinculado.
 * 3. Verifica la hora (±5 min), la firma y que la firma no se haya usado antes.
 *
 * Deja el dispositivo en $request->attributes->get('device'). Un dispositivo
 * revocado se rechaza en su siguiente petición: no hay sesiones que expirar.
 */
final class AuthenticateDevice
{
    /** Cada cuántos segundos, como mínimo, se actualiza el último contacto. */
    private const int TOUCH_EVERY = 60;

    public function __construct(
        private readonly TenantContext $context,
        private readonly DeviceDirectory $directory,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     * @param  string  $scheme  Texto que se firma: DeviceSignature::SCHEME_DEFAULT o SCHEME_ARCH.
     */
    public function handle(Request $request, Closure $next, string $scheme = DeviceSignature::SCHEME_DEFAULT): Response
    {
        $deviceId = (string) $request->header('X-Device-Id', '');
        $timestamp = (string) $request->header('X-Timestamp', '');
        $signature = (string) $request->header('X-Signature', '');

        if ($deviceId === '' || $timestamp === '' || $signature === '') {
            return $this->deny('Faltan las cabeceras de firma.');
        }

        $tenantId = $this->directory->tenantIdForDevice($deviceId);
        $tenant = $tenantId === null ? null : Tenant::query()->find($tenantId);

        if ($tenant === null) {
            return $this->deny('Dispositivo desconocido.');
        }

        $this->context->set($tenant);

        $device = Device::query()->where('uuid', $deviceId)->first();

        if ($device === null || ! $device->isActive()) {
            return $this->deny('El dispositivo no está vinculado o fue revocado.');
        }

        if (! DeviceSignature::isFresh($timestamp)) {
            return $this->deny('La hora del dispositivo difiere más de 5 minutos de la del servidor.');
        }

        $canonical = DeviceSignature::canonical($request, $timestamp, $scheme);

        if (! DeviceSignature::matches((string) $device->secret, $canonical, $signature)) {
            return $this->deny('Firma inválida.');
        }

        // Una firma solo vale una vez: evita que alguien repita una petición capturada.
        $ttl = DeviceSignature::MAX_CLOCK_SKEW * 2;
        if (! Cache::add('device-signature:'.$device->id.':'.strtolower($signature), true, $ttl)) {
            return $this->deny('Petición repetida.');
        }

        if (! $tenant->canOperate()) {
            return new JsonResponse(['message' => 'La cuenta del cliente está suspendida.'], 403);
        }

        $this->touch($device, $request);
        $request->attributes->set('device', $device);

        return $next($request);
    }

    private function touch(Device $device, Request $request): void
    {
        if ($device->last_seen_at !== null && $device->last_seen_at->diffInSeconds(now()) < self::TOUCH_EVERY) {
            return;
        }

        $device->last_seen_at = now()->toImmutable();
        $device->last_ip = $request->ip();
        $device->saveQuietly();
    }

    private function deny(string $message): JsonResponse
    {
        return new JsonResponse(['message' => $message], 401);
    }
}
