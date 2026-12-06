<?php

declare(strict_types=1);

use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Driver;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/*
| Transportistas y choferes (CAT-06).
*/

beforeEach(function (): void {
    $this->manager = User::factory()->withRole(DefaultRole::OperationsManager)->create();
    $this->tenant = $this->manager->tenant;
});

it('crea un transportista y guarda la CLABE cifrada', function (): void {
    $this->actingAs($this->manager)
        ->post('/catalogos/transportistas', [
            'name' => 'Fletes Hernández',
            'rfc' => 'heaj800101ab1',
            'bank_account' => '0123 4567 8901 2345 67',
            'is_active' => '1',
        ])
        ->assertRedirect('/catalogos/transportistas');

    $carrier = inTenant($this->tenant, fn () => Carrier::query()->sole());
    $raw = DB::table('carriers')->where('id', $carrier->id)->value('bank_account');

    expect($carrier->rfc)->toBe('HEAJ800101AB1')
        ->and($carrier->bank_account)->toBe('012345678901234567')
        ->and($raw)->not->toContain('012345678901234567')
        ->and($carrier->maskedBankAccount())->toBe('•••• 4567');
});

it('conserva la CLABE guardada si al editar el campo llega vacío', function (): void {
    $carrier = inTenant($this->tenant, fn () => Carrier::factory()->create(['bank_account' => '012345678901234567']));

    $this->actingAs($this->manager)
        ->put("/catalogos/transportistas/{$carrier->id}", ['name' => 'Nuevo nombre', 'bank_account' => ''])
        ->assertRedirect();

    $fresh = inTenant($this->tenant, fn () => $carrier->fresh());

    expect($fresh?->name)->toBe('Nuevo nombre')
        ->and($fresh?->bank_account)->toBe('012345678901234567');
});

it('nunca muestra la CLABE completa en pantalla', function (): void {
    $carrier = inTenant($this->tenant, fn () => Carrier::factory()->create(['bank_account' => '012345678901234567']));

    $this->actingAs($this->manager)
        ->get("/catalogos/transportistas/{$carrier->id}/editar")
        ->assertOk()
        ->assertSee('•••• 4567')
        ->assertDontSee('012345678901234567');
});

it('valida RFC y CLABE', function (): void {
    $this->actingAs($this->manager)
        ->post('/catalogos/transportistas', ['name' => 'X', 'rfc' => 'NO-ES-RFC', 'bank_account' => '123'])
        ->assertSessionHasErrors(['rfc', 'bank_account']);
});

it('crea un chofer ligado a un transportista del cliente', function (): void {
    $carrier = inTenant($this->tenant, fn () => Carrier::factory()->create());

    $this->actingAs($this->manager)
        ->post('/catalogos/choferes', ['name' => 'Juan Pérez', 'carrier_id' => $carrier->id, 'phone' => '3312345678', 'is_active' => '1'])
        ->assertRedirect('/catalogos/choferes');

    $driver = inTenant($this->tenant, fn () => Driver::query()->sole());

    expect($driver->carrier_id)->toBe($carrier->id);
});

it('no acepta un transportista de otro cliente para el chofer', function (): void {
    $foreign = inTenant(Tenant::factory()->create(), fn () => Carrier::factory()->create());

    $this->actingAs($this->manager)
        ->post('/catalogos/choferes', ['name' => 'Juan Pérez', 'carrier_id' => $foreign->id])
        ->assertSessionHasErrors('carrier_id');
});

it('responde 404 al editar transportistas o choferes de otro cliente', function (): void {
    [$carrier, $driver] = inTenant(Tenant::factory()->create(), fn () => [Carrier::factory()->create(), Driver::factory()->create()]);

    $this->actingAs($this->manager)->get("/catalogos/transportistas/{$carrier->id}/editar")->assertNotFound();
    $this->actingAs($this->manager)->get("/catalogos/choferes/{$driver->id}/editar")->assertNotFound();
});

it('niega la lista de transportistas al rol de consulta', function (): void {
    $viewer = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Viewer)->create();

    $this->actingAs($viewer)->get('/catalogos/transportistas')->assertForbidden();
});
