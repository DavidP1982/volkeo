<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditEntry;
use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\HaulRoute;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Settlements\Enums\RateUnit;
use App\Domain\Settlements\Models\Rate;
use App\Domain\Settlements\Support\RateResolver;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;

/*
| Tarifas por ruta, transportista, material o sitio (COR-01).
*/

beforeEach(function (): void {
    $this->finance = User::factory()->withRole(DefaultRole::Finance)->create();
    $this->tenant = $this->finance->tenant;

    [$this->site, $this->route, $this->carrier, $this->material] = inTenant($this->tenant, function (): array {
        $site = Site::factory()->create();

        return [
            $site,
            HaulRoute::factory()->create(['origin_site_id' => $site->id, 'distance_km' => '12.50']),
            Carrier::factory()->create(),
            Material::factory()->create(['density' => '1.650']),
        ];
    });
});

/**
 * Acarreo de prueba con los datos del beforeEach.
 *
 * @param  array<string, mixed>  $attributes
 */
function rateHaul(array $attributes = []): Haul
{
    return inTenant(test()->tenant, fn () => Haul::factory()->create(array_merge([
        'site_id' => test()->site->id,
        'route_id' => test()->route->id,
        'carrier_id' => test()->carrier->id,
        'material_id' => test()->material->id,
        'volume' => '13.50',
        'occurred_at' => '2026-12-05 18:00:00',
    ], $attributes)));
}

/**
 * Tarifa de prueba.
 *
 * @param  array<string, mixed>  $attributes
 */
function makeRate(array $attributes = []): Rate
{
    return inTenant(test()->tenant, fn () => Rate::factory()->create(array_merge(['valid_from' => '2026-01-01'], $attributes)));
}

function quoteFor(Haul $haul): ?App\Domain\Settlements\Support\RateQuote
{
    return inTenant(test()->tenant, fn () => app(RateResolver::class)->quote($haul->fresh() ?? $haul));
}

it('crea una tarifa por ruta y la deja en la bitácora', function (): void {
    $this->actingAs($this->finance)
        ->post('/tarifas', [
            'route_id' => $this->route->id,
            'unit' => 'trip',
            'price' => '1200.50',
            'valid_from' => '2026-12-01',
            'is_active' => '1',
        ])
        ->assertRedirect('/tarifas');

    $rate = inTenant($this->tenant, fn () => Rate::query()->sole());

    expect($rate->unit)->toBe(RateUnit::Trip)
        ->and($rate->price)->toBe('1200.50')
        ->and($rate->valid_to)->toBeNull()
        ->and(AuditEntry::query()->where('event', 'rate_created')->exists())->toBeTrue();

    $this->actingAs($this->finance)->get('/tarifas')->assertOk()->assertSee('$1,200.50 / viaje', false);
});

it('rechaza tarifas iguales con vigencias encimadas y acepta la que sigue', function (): void {
    makeRate(['route_id' => $this->route->id, 'valid_from' => '2026-01-01', 'valid_to' => '2026-06-30']);
    $base = ['route_id' => $this->route->id, 'unit' => 'm3', 'price' => '90', 'is_active' => '1'];

    $this->actingAs($this->finance)
        ->post('/tarifas', [...$base, 'valid_from' => '2026-06-30'])
        ->assertSessionHasErrors('valid_from');

    $this->actingAs($this->finance)
        ->post('/tarifas', [...$base, 'valid_from' => '2026-07-01'])
        ->assertSessionHasNoErrors();

    // Otra dimensión (por transportista) sí puede convivir en las mismas fechas.
    $this->actingAs($this->finance)
        ->post('/tarifas', [...$base, 'carrier_id' => $this->carrier->id, 'valid_from' => '2026-03-01'])
        ->assertSessionHasNoErrors();

    expect(inTenant($this->tenant, fn () => Rate::query()->count()))->toBe(3);
});

it('valida fechas, precio y que todo sea del mismo cliente', function (): void {
    $foreignRoute = inTenant(Tenant::factory()->create(), fn () => HaulRoute::factory()->create());

    $this->actingAs($this->finance)
        ->post('/tarifas', [
            'route_id' => $foreignRoute->id,
            'unit' => 'litros',
            'price' => '-1',
            'valid_from' => '2026-12-10',
            'valid_to' => '2026-12-01',
        ])
        ->assertSessionHasErrors(['route_id', 'unit', 'price', 'valid_to']);
});

it('aplica la tarifa más específica vigente', function (): void {
    makeRate(['price' => '80.00']);                                                      // general por m³
    makeRate(['site_id' => $this->site->id, 'price' => '82.00']);                       // por sitio
    makeRate(['carrier_id' => $this->carrier->id, 'price' => '84.00']);                 // por transportista
    $route = makeRate(['route_id' => $this->route->id, 'unit' => RateUnit::Trip, 'price' => '1200.00']);
    makeRate(['route_id' => $this->route->id, 'price' => '99.00', 'is_active' => false]); // inactiva

    $quote = quoteFor(rateHaul());

    expect($quote?->rate->id)->toBe($route->id)
        ->and($quote?->quantity)->toBe('1.000')
        ->and($quote?->amount)->toBe('1200.00');

    // Sin ruta en el acarreo, gana la del transportista.
    expect(quoteFor(rateHaul(['route_id' => null]))?->amount)->toBe('1134.00'); // 13.50 × 84
});

it('calcula por m³, tonelada y km con centavos exactos', function (): void {
    $haul = rateHaul(['volume' => '13.50']);

    $rate = makeRate(['unit' => RateUnit::CubicMeter, 'price' => '85.00']);
    expect(quoteFor($haul)?->amount)->toBe('1147.50');

    inTenant($this->tenant, fn () => $rate->forceFill(['unit' => RateUnit::Tonne, 'price' => '50.00'])->save());
    // 13.50 m³ × 1.650 t/m³ = 22.275 t × 50 = 1113.75
    expect(quoteFor($haul)?->quantity)->toBe('22.275')
        ->and(quoteFor($haul)?->amount)->toBe('1113.75');

    inTenant($this->tenant, fn () => $rate->forceFill(['unit' => RateUnit::Kilometer, 'price' => '20.00'])->save());
    // 12.50 km × 20 = 250.00
    expect(quoteFor($haul)?->amount)->toBe('250.00');
});

it('explica por qué no puede calcular y respeta la vigencia en hora local', function (): void {
    makeRate(['unit' => RateUnit::Tonne, 'valid_from' => '2026-12-01']);
    inTenant($this->tenant, fn () => $this->material->forceFill(['density' => null])->save());

    $quote = quoteFor(rateHaul(['occurred_at' => '2026-12-05 18:00:00']));
    expect($quote?->amount)->toBeNull()
        ->and($quote?->problem)->toContain('densidad');

    // 2026-12-01 05:00 UTC es 30 de noviembre en Ciudad de México: aún no aplica.
    expect(quoteFor(rateHaul(['occurred_at' => '2026-12-01 05:00:00'])))->toBeNull();
});

it('no usa tarifas de otro cliente', function (): void {
    inTenant(Tenant::factory()->create(), fn () => Rate::factory()->create(['valid_from' => '2026-01-01']));

    expect(quoteFor(rateHaul()))->toBeNull();
});

it('muestra tarifa e importe en el acarreo solo a quien ve tarifas', function (): void {
    makeRate(['price' => '85.00']);
    $haul = rateHaul();
    $resident = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Resident)->create();
    assignSites($resident, $this->site);

    $this->actingAs($this->finance)->get("/acarreos/{$haul->id}")
        ->assertOk()->assertSee('Importe estimado')->assertSee('$1,147.50', false);

    $this->actingAs($resident)->get("/acarreos/{$haul->id}")
        ->assertOk()->assertDontSee('Importe estimado');
});

it('deja ver tarifas al gerente sin editarlas y las oculta al checador y transportista', function (): void {
    $rate = makeRate();
    $manager = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::OperationsManager)->create();
    $checker = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Checker)->create();
    $carrierUser = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Carrier)->create();

    $this->actingAs($manager)->get('/tarifas')->assertOk()->assertDontSee('Nueva tarifa');
    $this->actingAs($manager)->get('/tarifas/nuevo')->assertForbidden();
    $this->actingAs($manager)->put("/tarifas/{$rate->id}", ['unit' => 'm3', 'price' => '1', 'valid_from' => '2026-01-01'])->assertForbidden();
    $this->actingAs($checker)->get('/tarifas')->assertForbidden();
    $this->actingAs($carrierUser)->get('/tarifas')->assertForbidden();
});

it('da 404 con tarifas de otro cliente', function (): void {
    $foreign = inTenant(Tenant::factory()->create(), fn () => Rate::factory()->create());

    $this->actingAs($this->finance)->get("/tarifas/{$foreign->id}/editar")->assertNotFound();
    $this->actingAs($this->finance)
        ->put("/tarifas/{$foreign->id}", ['unit' => 'm3', 'price' => '1', 'valid_from' => '2026-01-01'])
        ->assertNotFound();
});
