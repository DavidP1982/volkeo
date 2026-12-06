<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditEntry;
use App\Domain\Capture\Enums\DeviceStatus;
use App\Domain\Capture\Models\Device;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;

/*
| Panel de dispositivos (CAP-05): alta, código de vinculación y revocación.
*/

beforeEach(function (): void {
    $this->manager = User::factory()->withRole(DefaultRole::OperationsManager)->create();
    $this->tenant = $this->manager->tenant;
    $this->site = inTenant($this->tenant, fn () => Site::factory()->create());
});

it('da de alta un dispositivo por vincular y muestra su código una sola vez', function (): void {
    $response = $this->actingAs($this->manager)->post('/catalogos/dispositivos', [
        'name' => 'Celular banco norte',
        'type' => 'app',
        'site_id' => $this->site->id,
        'user_id' => $this->manager->id,
    ]);

    $device = inTenant($this->tenant, fn () => Device::query()->sole());
    $code = session('pairing_code');

    $response->assertRedirect("/catalogos/dispositivos/{$device->id}/editar");
    expect($device->status)->toBe(DeviceStatus::Pending)
        ->and($device->secret)->toBeNull()
        ->and($code)->toMatch('/^[A-Z2-9]{4}-[A-Z2-9]{4}$/')
        ->and($device->pairing_code_hash)->not->toBe($code)
        ->and($device->pairing_code_hash)->not->toContain(str_replace('-', '', (string) $code))
        ->and(AuditEntry::query()->where('event', 'device_created')->exists())->toBeTrue()
        ->and(AuditEntry::query()->where('event', 'device_pairing_code_issued')->exists())->toBeTrue();

    $this->actingAs($this->manager)
        ->get("/catalogos/dispositivos/{$device->id}/editar")
        ->assertOk()
        ->assertSee($code);

    $this->actingAs($this->manager)
        ->get("/catalogos/dispositivos/{$device->id}/editar")
        ->assertOk()
        ->assertDontSee($code);
});

it('anula la llave de un dispositivo vinculado al generar un código nuevo', function (): void {
    $device = inTenant($this->tenant, fn () => Device::factory()->active()->create(['site_id' => $this->site->id]));

    $this->actingAs($this->manager)
        ->post("/catalogos/dispositivos/{$device->id}/codigo")
        ->assertRedirect();

    $device = inTenant($this->tenant, fn () => $device->fresh());
    expect($device?->status)->toBe(DeviceStatus::Pending)
        ->and($device?->secret)->toBeNull()
        ->and($device?->hasValidPairingCode())->toBeTrue();
});

it('revoca un dispositivo de inmediato y lo deja en la bitácora', function (): void {
    $device = inTenant($this->tenant, fn () => Device::factory()->active()->create(['site_id' => $this->site->id]));

    $this->actingAs($this->manager)
        ->post("/catalogos/dispositivos/{$device->id}/revocar")
        ->assertRedirect('/catalogos/dispositivos');

    $device = inTenant($this->tenant, fn () => $device->fresh());
    expect($device?->status)->toBe(DeviceStatus::Revoked)
        ->and($device?->secret)->toBeNull()
        ->and($device?->revoked_by_id)->toBe($this->manager->id)
        ->and(AuditEntry::query()->where('event', 'device_revoked')->exists())->toBeTrue();
});

it('deja ver pero no administrar dispositivos al residente', function (): void {
    $resident = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Resident)->create();
    $device = inTenant($this->tenant, fn () => Device::factory()->active()->create(['site_id' => $this->site->id]));

    $this->actingAs($resident)->get('/catalogos/dispositivos')->assertOk()->assertSee($device->name);
    $this->actingAs($resident)->get('/catalogos/dispositivos/nuevo')->assertForbidden();
    $this->actingAs($resident)->post("/catalogos/dispositivos/{$device->id}/revocar")->assertForbidden();
    $this->actingAs($resident)->post("/catalogos/dispositivos/{$device->id}/codigo")->assertForbidden();

    expect(inTenant($this->tenant, fn () => $device->fresh()?->status))->toBe(DeviceStatus::Active);
});

it('no deja ver dispositivos al checador', function (): void {
    $checker = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Checker)->create();

    $this->actingAs($checker)->get('/catalogos/dispositivos')->assertForbidden();
});

it('responde 404 al tocar dispositivos de otro cliente', function (): void {
    $foreign = inTenant(Tenant::factory()->create(), fn () => Device::factory()->active()->create());

    $this->actingAs($this->manager)->get("/catalogos/dispositivos/{$foreign->id}/editar")->assertNotFound();
    $this->actingAs($this->manager)->post("/catalogos/dispositivos/{$foreign->id}/revocar")->assertNotFound();
    $this->actingAs($this->manager)->post("/catalogos/dispositivos/{$foreign->id}/codigo")->assertNotFound();

    expect(inTenant($foreign->tenant, fn () => $foreign->fresh()?->status))->toBe(DeviceStatus::Active);
});

it('rechaza un sitio o un checador de otro cliente', function (): void {
    $otherTenant = Tenant::factory()->create();
    $foreignSite = inTenant($otherTenant, fn () => Site::factory()->create());
    $foreignUser = User::factory()->forTenant($otherTenant)->create();

    $this->actingAs($this->manager)->post('/catalogos/dispositivos', [
        'name' => 'Celular', 'type' => 'app', 'site_id' => $foreignSite->id, 'user_id' => $foreignUser->id,
    ])->assertSessionHasErrors(['site_id', 'user_id']);

    expect(inTenant($this->tenant, fn () => Device::query()->count()))->toBe(0);
});
