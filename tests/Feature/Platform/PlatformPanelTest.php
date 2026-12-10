<?php

declare(strict_types=1);

use App\Domain\Billing\Models\CreditPack;
use App\Domain\Billing\Models\Plan;
use App\Domain\Capture\Models\Device;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Catalogs\Support\TruckQrCode;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Identity\Authorization\PlatformRole;
use App\Domain\Tenants\Enums\TenantStatus;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/*
| Panel de plataforma (MAS-01, MAS-02): solo MASTER y soporte lo ven,
| solo MASTER cambia algo. Suspender corta la captura de los dispositivos.
*/

beforeEach(function (): void {
    Storage::fake('local');
    $this->client = Tenant::factory()->create(['name' => 'Constructora Norte', 'status' => TenantStatus::Trial]);
});

/**
 * Usuario de plataforma con 2FA confirmado (el panel lo exige).
 */
function platformPanelUser(PlatformRole $role = PlatformRole::Master): User
{
    return User::factory()->platform()->create([
        'platform_role' => $role,
        'two_factor_secret' => encrypt('SECRETO'),
        'two_factor_recovery_codes' => encrypt(json_encode(['codigo-1'])),
        'two_factor_confirmed_at' => now(),
    ]);
}

/**
 * Administrador del cliente con 2FA confirmado.
 */
function platformPanelTenantAdmin(Tenant $tenant): User
{
    return User::factory()->forTenant($tenant)->withRole(DefaultRole::Admin)->create([
        'two_factor_secret' => encrypt('SECRETO'),
        'two_factor_recovery_codes' => encrypt(json_encode(['codigo-1'])),
        'two_factor_confirmed_at' => now(),
    ]);
}

it('niega el panel de plataforma a un administrador de cliente', function (): void {
    $this->actingAs(platformPanelTenantAdmin($this->client))
        ->get('/plataforma/clientes')
        ->assertForbidden();
});

it('lleva al usuario de plataforma del panel a la lista de clientes', function (): void {
    $this->actingAs(platformPanelUser())
        ->get('/panel')
        ->assertRedirect(route('platform.tenants.index'));
});

it('lista los clientes con su estatus y su saldo', function (): void {
    $this->actingAs(platformPanelUser())
        ->get('/plataforma/clientes')
        ->assertOk()
        ->assertSee('Constructora Norte');

    $this->actingAs(platformPanelUser())
        ->get('/plataforma/clientes?q=Norte')
        ->assertOk()
        ->assertSee('Constructora Norte');

    $this->actingAs(platformPanelUser())
        ->get(route('platform.tenants.show', $this->client))
        ->assertOk()
        ->assertSee('Constructora Norte');
});

it('deja ver a soporte pero no suspender ni ajustar créditos', function (): void {
    $support = platformPanelUser(PlatformRole::Support);

    $this->actingAs($support)->get(route('platform.tenants.show', $this->client))->assertOk();
    $this->actingAs($support)
        ->post(route('platform.tenants.suspend', $this->client), ['reason' => 'Falta de pago'])
        ->assertForbidden();
    $this->actingAs($support)
        ->post(route('platform.tenants.credits', $this->client), ['quantity' => 50, 'reason' => 'Cortesía'])
        ->assertForbidden();

    expect($this->client->fresh()?->status)->toBe(TenantStatus::Trial);
});

it('suspende un cliente, corta la captura y al reactivar regresa su estatus anterior', function (): void {
    [$device, $truck, $material] = inTenant($this->client, function (): array {
        $site = Site::factory()->create();

        return [Device::factory()->active('k1')->create(['site_id' => $site->id]), Truck::factory()->create(), Material::factory()->create()];
    });
    $master = platformPanelUser();

    $this->actingAs($master)
        ->post(route('platform.tenants.suspend', $this->client), ['reason' => 'Falta de pago'])
        ->assertRedirect(route('platform.tenants.show', $this->client));

    $tenant = $this->client->fresh();
    expect($tenant?->status)->toBe(TenantStatus::Suspended)
        ->and($tenant?->suspension_reason)->toBe('Falta de pago')
        ->and($tenant?->suspended_at)->not->toBeNull();

    deviceCall($device, 'k1', 'POST', '/api/device/v1/hauls', ['hauls' => [[
        'client_uuid' => (string) Str::uuid(),
        'occurred_at' => now()->subMinutes(5)->toIso8601String(),
        'qr' => app(TruckQrCode::class)->payload($truck),
        'material_id' => $material->id,
        'fill_percentage' => 100,
        'direction' => 'exit',
    ]]])->assertForbidden();

    $this->actingAs($master)
        ->post(route('platform.tenants.reactivate', $this->client), ['reason' => 'Pago recibido'])
        ->assertRedirect(route('platform.tenants.show', $this->client));

    $tenant = $this->client->fresh();
    expect($tenant?->status)->toBe(TenantStatus::Trial)
        ->and($tenant?->suspended_at)->toBeNull();
});

it('pide un motivo para suspender', function (): void {
    $this->actingAs(platformPanelUser())
        ->post(route('platform.tenants.suspend', $this->client), ['reason' => ''])
        ->assertSessionHasErrors('reason');

    expect($this->client->fresh()?->status)->toBe(TenantStatus::Trial);
});

it('ajusta los créditos de un cliente desde el panel', function (): void {
    $this->actingAs(platformPanelUser())
        ->post(route('platform.tenants.credits', $this->client), ['quantity' => 250, 'reason' => 'Cortesía de arranque'])
        ->assertRedirect(route('platform.tenants.show', $this->client));

    expect($this->client->fresh()?->credit_balance)->toBe(250);

    $this->actingAs(platformPanelUser())
        ->post(route('platform.tenants.credits', $this->client), ['quantity' => 0, 'reason' => 'Nada'])
        ->assertSessionHasErrors('quantity');
});

it('da de alta y edita planes sin cambiar el precio de Stripe', function (): void {
    $master = platformPanelUser();

    $this->actingAs($master)->post(route('platform.catalog.plans.store'), [
        'name' => 'Básico', 'stripe_price_id' => 'no_es_precio', 'interval' => 'month',
        'price' => '1499.00', 'currency' => 'mxn', 'hauls_included' => 500, 'is_active' => '1',
    ])->assertSessionHasErrors('stripe_price_id');

    $this->actingAs($master)->post(route('platform.catalog.plans.store'), [
        'name' => 'Básico', 'stripe_price_id' => 'price_basico', 'interval' => 'month',
        'price' => '1499.00', 'currency' => 'mxn', 'hauls_included' => 500, 'is_active' => '1',
    ])->assertRedirect(route('platform.catalog.index'));

    $plan = Plan::query()->where('stripe_price_id', 'price_basico')->firstOrFail();
    expect($plan->hauls_included)->toBe(500);

    $this->actingAs($master)->post(route('platform.catalog.plans.store'), [
        'name' => 'Otro', 'stripe_price_id' => 'price_basico', 'interval' => 'month',
        'price' => '99.00', 'currency' => 'mxn', 'hauls_included' => 1, 'is_active' => '1',
    ])->assertSessionHasErrors('stripe_price_id');

    $this->actingAs($master)->put(route('platform.catalog.plans.update', $plan), [
        'name' => 'Básico', 'stripe_price_id' => 'price_otro', 'interval' => 'month',
        'price' => '1499.00', 'currency' => 'mxn', 'hauls_included' => 500, 'is_active' => '1',
    ])->assertSessionHasErrors('stripe_price_id');

    $this->actingAs($master)->put(route('platform.catalog.plans.update', $plan), [
        'name' => 'Básico 2026', 'interval' => 'month',
        'price' => '1599.00', 'currency' => 'mxn', 'hauls_included' => 600, 'is_active' => '0',
    ])->assertRedirect(route('platform.catalog.index'));

    $plan->refresh();
    expect($plan->name)->toBe('Básico 2026')
        ->and($plan->stripe_price_id)->toBe('price_basico')
        ->and($plan->is_active)->toBeFalse();

    $this->actingAs($master)->get(route('platform.catalog.index'))->assertOk()->assertSee('Básico 2026');
    $this->actingAs($master)->get(route('platform.catalog.plans.edit', $plan))->assertOk();
    $this->actingAs($master)->get(route('platform.catalog.plans.create'))->assertOk();
});

it('da de alta paquetes de créditos y soporte solo los ve', function (): void {
    $this->actingAs(platformPanelUser())->post(route('platform.catalog.packs.store'), [
        'name' => 'Paquete 1,000', 'stripe_price_id' => 'price_mil', 'credits' => 1000,
        'price' => '500.00', 'currency' => 'mxn', 'is_active' => '1',
    ])->assertRedirect(route('platform.catalog.index'));

    $pack = CreditPack::query()->where('stripe_price_id', 'price_mil')->firstOrFail();
    $support = platformPanelUser(PlatformRole::Support);

    $this->actingAs($support)->get(route('platform.catalog.packs.edit', $pack))->assertOk()->assertDontSee('Guardar');
    $this->actingAs($support)->get(route('platform.catalog.packs.create'))->assertForbidden();
    $this->actingAs($support)->put(route('platform.catalog.packs.update', $pack), [
        'name' => 'Cambio', 'credits' => 1, 'price' => '1.00', 'currency' => 'mxn', 'is_active' => '1',
    ])->assertForbidden();
});
