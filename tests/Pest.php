<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Configuración de Pest
|--------------------------------------------------------------------------
|
| Las pruebas de tests/Feature usan la aplicación completa de Laravel
| (Tests\TestCase) y una base de datos limpia en cada prueba.
| Las pruebas de tests/Unit no cargan Laravel: son lógica pura.
|
*/

pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/**
 * Ejecuta $callback con $tenant como cliente activo, por ejemplo para crear
 * datos de prueba de modelos que usan BelongsToTenant.
 *
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function inTenant(App\Domain\Tenants\Models\Tenant $tenant, Closure $callback): mixed
{
    return app(App\Support\Tenancy\TenantContext::class)->run($tenant, $callback);
}

/**
 * Asigna sitios a un usuario (ROL-03), como lo hace la pantalla de usuarios.
 */
function assignSites(App\Models\User $user, App\Domain\Catalogs\Models\Site|int ...$sites): void
{
    $ids = array_map(fn (App\Domain\Catalogs\Models\Site|int $site): int => is_int($site) ? $site : $site->id, $sites);

    $user->sites()->syncWithPivotValues($ids, ['tenant_id' => $user->tenant_id]);
}

/**
 * Envía una petición a la API de dispositivos firmada como lo haría el
 * dispositivo (ver docs/dispositivos.md).
 *
 * @param  array<string, mixed>|string|null  $body  Arreglo (se manda como JSON) o bytes tal cual.
 */
function deviceCall(
    App\Domain\Capture\Models\Device $device,
    string $key,
    string $method,
    string $uri,
    array|string|null $body = null,
    ?int $timestamp = null,
    string $contentType = 'application/json',
): Illuminate\Testing\TestResponse {
    $content = match (true) {
        $body === null => '',
        is_string($body) => $body,
        default => (string) json_encode($body),
    };
    $ts = (string) ($timestamp ?? now()->getTimestamp());
    $canonical = implode("\n", [$ts, $method, (string) parse_url($uri, PHP_URL_PATH), hash('sha256', $content)]);

    return test()->call($method, $uri, [], [], [], [
        'HTTP_X_DEVICE_ID' => $device->uuid,
        'HTTP_X_TIMESTAMP' => $ts,
        'HTTP_X_SIGNATURE' => App\Domain\Capture\Support\DeviceSignature::sign($key, $canonical),
        'CONTENT_TYPE' => $contentType,
        'HTTP_ACCEPT' => 'application/json',
    ], $content);
}
