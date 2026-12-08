<?php

declare(strict_types=1);

use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Hauls\Actions\BuildPanelSummary;
use App\Domain\Hauls\Enums\HaulStatus;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Settlements\Actions\GenerateSettlement;
use App\Domain\Settlements\Enums\RateUnit;
use App\Domain\Settlements\Models\Rate;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;

/*
| Indicadores del panel (PAN-01). Periodo de prueba: diciembre de 2026, hora de Ciudad de México.
*/

beforeEach(function (): void {
    $this->finance = User::factory()->withRole(DefaultRole::Finance)->create();
    $this->tenant = $this->finance->tenant;

    [$this->north, $this->south, $this->carrier, $this->tepetate, $this->truckA, $this->truckB] = inTenant($this->tenant, function (): array {
        $carrier = Carrier::factory()->create();
        Rate::factory()->create(['carrier_id' => $carrier->id, 'unit' => RateUnit::CubicMeter, 'price' => '80.00', 'valid_from' => '2026-01-01']);

        return [
            Site::factory()->create(['name' => 'Banco Norte']),
            Site::factory()->create(['name' => 'Tiro Sur']),
            $carrier,
            Material::factory()->create(['density' => '1.500']),
            Truck::factory()->create(),
            Truck::factory()->create(),
        ];
    });
});

/**
 * @param  array<string, mixed>  $attributes
 */
function panelHaul(array $attributes = []): Haul
{
    return inTenant(test()->tenant, fn () => Haul::factory()->create(array_merge([
        'site_id' => test()->north->id,
        'truck_id' => test()->truckA->id,
        'carrier_id' => test()->carrier->id,
        'material_id' => test()->tepetate->id,
        'volume' => '10.00',
        'status' => HaulStatus::Validated,
        'occurred_at' => '2026-12-03 18:00:00',
    ], $attributes)));
}

function panelSummary(User $user, ?int $siteId = null): App\Domain\Hauls\Data\PanelSummary
{
    return inTenant(test()->tenant, fn () => app(BuildPanelSummary::class)->handle($user, '2026-12-01', '2026-12-31', 'America/Mexico_City', $siteId));
}

it('calcula viajes, volumen, toneladas, camiones e importe del periodo', function (): void {
    panelHaul();
    panelHaul(['truck_id' => $this->truckB->id, 'volume' => '14.50', 'occurred_at' => '2026-12-10 15:00:00']);
    panelHaul(['status' => HaulStatus::Pending, 'volume' => '5.00']);
    panelHaul(['status' => HaulStatus::Rejected, 'volume' => '99.00']);
    // 1 de diciembre 05:00 UTC todavía es noviembre en Ciudad de México.
    panelHaul(['occurred_at' => '2026-12-01 05:00:00', 'volume' => '50.00']);
    inTenant(Tenant::factory()->create(), fn () => Haul::factory()->create(['occurred_at' => '2026-12-03 18:00:00', 'status' => HaulStatus::Validated]));

    $summary = panelSummary($this->finance);

    expect($summary->trips)->toBe(3)
        ->and($summary->validated)->toBe(2)
        ->and($summary->pending)->toBe(1)
        ->and($summary->volume)->toBe('29.500')
        ->and($summary->tonnes)->toBe('44.250')
        ->and($summary->activeTrucks)->toBe(2)
        // Validados sin corte: (10 + 14.5) m³ × $80.
        ->and($summary->toSettle)->toBe('1960.00')
        ->and($summary->withoutRate)->toBe(0)
        ->and($summary->inOpenSettlements)->toBe('0.00');
});

it('pasa al corte lo que ya se cortó y cuenta lo que no tiene tarifa', function (): void {
    panelHaul();
    panelHaul(['occurred_at' => '2026-12-04 18:00:00']);
    inTenant($this->tenant, fn () => app(GenerateSettlement::class)->handle($this->finance, $this->carrier->id, null, '2026-12-03', '2026-12-03'));
    $noRate = inTenant($this->tenant, fn () => Carrier::factory()->create());
    panelHaul(['carrier_id' => $noRate->id]);

    $summary = panelSummary($this->finance);

    expect($summary->toSettle)->toBe('800.00')
        ->and($summary->withoutRate)->toBe(1)
        ->and($summary->inOpenSettlements)->toBe('800.00');
});

it('filtra por sitio y respeta los sitios del residente, sin mostrarle importes', function (): void {
    panelHaul();
    panelHaul(['site_id' => $this->south->id, 'volume' => '7.00']);

    expect(panelSummary($this->finance, $this->south->id)->trips)->toBe(1);

    $resident = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Resident)->create();
    assignSites($resident, $this->south);

    $summary = panelSummary($resident);
    expect($summary->trips)->toBe(1)
        ->and($summary->volume)->toBe('7.000')
        ->and($summary->toSettle)->toBeNull()
        ->and($summary->inOpenSettlements)->toBeNull();
});

it('muestra los indicadores en el panel y solo el saludo al checador', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-20 18:00:00'));
    panelHaul();

    $this->actingAs($this->finance)->get('/panel')
        ->assertOk()
        ->assertSee('Camiones activos')
        ->assertSee('Importe por pagar')
        ->assertSee('$800.00', false);

    $checker = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Checker)->create();
    $this->actingAs($checker)->get('/panel')->assertOk()->assertDontSee('Camiones activos');

    $this->actingAs($this->finance)->get('/panel?from=2026-12-10&to=2026-12-01')->assertSessionHasErrors('to');
    $foreignSite = inTenant(Tenant::factory()->create(), fn () => Site::factory()->create());
    $this->actingAs($this->finance)->get("/panel?site_id={$foreignSite->id}")->assertSessionHasErrors('site_id');
});
