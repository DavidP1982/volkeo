<?php

declare(strict_types=1);

use App\Domain\Capture\Actions\IssuePairingCode;
use App\Domain\Capture\Enums\DeviceStatus;
use App\Domain\Capture\Models\Device;
use App\Domain\Capture\Support\DeviceSignature;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Tenants\Enums\TenantStatus;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use Illuminate\Testing\TestResponse;

/*
| API de dispositivos (CAP-05): vinculación con código, firma HMAC y revocación.
*/

/**
 * Envía una petición firmada como lo haría el dispositivo.
 *
 * @param  array<string, mixed>|null  $body
 */
function deviceCall(Device $device, string $key, string $method, string $uri, ?array $body = null, ?int $timestamp = null): TestResponse
{
    $content = $body === null ? '' : (string) json_encode($body);
    $ts = (string) ($timestamp ?? time());
    $canonical = implode("\n", [$ts, $method, parse_url($uri, PHP_URL_PATH), hash('sha256', $content)]);

    return test()->call($method, $uri, [], [], [], [
        'HTTP_X_DEVICE_ID' => $device->uuid,
        'HTTP_X_TIMESTAMP' => $ts,
        'HTTP_X_SIGNATURE' => DeviceSignature::sign($key, $canonical),
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
    ], $content);
}

beforeEach(function (): void {
    $this->manager = User::factory()->withRole(DefaultRole::OperationsManager)->create();
    $this->tenant = $this->manager->tenant;
    $this->site = inTenant($this->tenant, fn () => Site::factory()->create(['name' => 'Banco Norte']));
});

it('canjea el código una sola vez y entrega identificador y llave', function (): void {
    $device = inTenant($this->tenant, fn () => Device::factory()->create(['site_id' => $this->site->id]));
    $code = inTenant($this->tenant, fn () => app(IssuePairingCode::class)->handle($this->manager, $device));

    $response = $this->postJson('/api/device/v1/pair', ['code' => strtolower(str_replace('-', ' ', $code)), 'app_version' => '1.0.0'])
        ->assertCreated()
        ->assertJsonPath('device_id', $device->uuid)
        ->assertJsonPath('site.name', 'Banco Norte');

    $key = (string) $response->json('key');
    $device = inTenant($this->tenant, fn () => $device->fresh());

    expect($key)->toHaveLength(64)
        ->and($device?->status)->toBe(DeviceStatus::Active)
        ->and($device?->secret)->toBe($key)
        ->and($device?->pairing_code_hash)->toBeNull()
        ->and($device?->app_version)->toBe('1.0.0');

    $this->postJson('/api/device/v1/pair', ['code' => $code])->assertUnprocessable();
});

it('rechaza un código vencido o inventado', function (): void {
    $device = inTenant($this->tenant, fn () => Device::factory()->create(['site_id' => $this->site->id]));
    $code = inTenant($this->tenant, fn () => app(IssuePairingCode::class)->handle($this->manager, $device));

    $this->travel(25)->hours();

    $this->postJson('/api/device/v1/pair', ['code' => $code])->assertUnprocessable();
    $this->postJson('/api/device/v1/pair', ['code' => 'AAAA-BBBB'])->assertUnprocessable();

    expect(inTenant($this->tenant, fn () => $device->fresh()?->status))->toBe(DeviceStatus::Pending);
});

it('entrega la configuración solo con datos del cliente del dispositivo', function (): void {
    $device = inTenant($this->tenant, fn () => Device::factory()->active('k1')->create(['site_id' => $this->site->id]));
    inTenant($this->tenant, fn () => Truck::factory()->create(['economic_number' => 'C-101']));
    inTenant(Tenant::factory()->create(), fn () => Truck::factory()->create(['economic_number' => 'AJENO-1']));

    deviceCall($device, 'k1', 'GET', '/api/device/v1/config')
        ->assertOk()
        ->assertJsonPath('site.name', 'Banco Norte')
        ->assertJsonCount(1, 'trucks')
        ->assertJsonPath('trucks.0.economic_number', 'C-101')
        ->assertJsonMissing(['economic_number' => 'AJENO-1']);
});

it('rechaza firmas inválidas, relojes desfasados y peticiones repetidas', function (): void {
    $device = inTenant($this->tenant, fn () => Device::factory()->active('k1')->create(['site_id' => $this->site->id]));

    deviceCall($device, 'otra-llave', 'GET', '/api/device/v1/config')->assertUnauthorized();
    deviceCall($device, 'k1', 'GET', '/api/device/v1/config', timestamp: time() - 600)->assertUnauthorized();

    $ts = time();
    deviceCall($device, 'k1', 'GET', '/api/device/v1/config', timestamp: $ts)->assertOk();
    deviceCall($device, 'k1', 'GET', '/api/device/v1/config', timestamp: $ts)->assertUnauthorized();

    $this->getJson('/api/device/v1/config')->assertUnauthorized();
});

it('rechaza al dispositivo en cuanto se revoca', function (): void {
    $device = inTenant($this->tenant, fn () => Device::factory()->active('k1')->create(['site_id' => $this->site->id]));

    deviceCall($device, 'k1', 'POST', '/api/device/v1/heartbeat', ['app_version' => '1.0.1'])->assertOk();

    $this->actingAs($this->manager)->post("/catalogos/dispositivos/{$device->id}/revocar");

    deviceCall($device, 'k1', 'POST', '/api/device/v1/heartbeat', ['app_version' => '1.0.2'])
        ->assertUnauthorized()
        ->assertJsonPath('message', 'El dispositivo no está vinculado o fue revocado.');
    expect(inTenant($this->tenant, fn () => $device->fresh()?->app_version))->toBe('1.0.1');
});

it('responde 403 si la cuenta del cliente está suspendida', function (): void {
    $device = inTenant($this->tenant, fn () => Device::factory()->active('k1')->create(['site_id' => $this->site->id]));
    $this->tenant->update(['status' => TenantStatus::Suspended]);

    deviceCall($device, 'k1', 'GET', '/api/device/v1/config')->assertForbidden();
});
