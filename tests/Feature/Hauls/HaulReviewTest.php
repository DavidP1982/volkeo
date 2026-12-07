<?php

declare(strict_types=1);

use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Hauls\Enums\HaulFlag;
use App\Domain\Hauls\Enums\HaulStatus;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Hauls\Models\HaulEvent;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Settlements\Enums\SettlementStatus;
use App\Domain\Settlements\Models\Settlement;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;

/*
| Listado, detalle y revisión de acarreos (ACA-01, 02, 03).
*/

beforeEach(function (): void {
    $this->resident = User::factory()->withRole(DefaultRole::Resident)->create();
    $this->tenant = $this->resident->tenant;

    [$this->site, $this->truck, $this->material] = inTenant($this->tenant, fn () => [
        Site::factory()->create(['name' => 'Banco Norte']),
        Truck::factory()->create(['economic_number' => 'C-101', 'capacity' => '14.00']),
        Material::factory()->create(['name' => 'Tepetate']),
    ]);

    assignSites($this->resident, $this->site);
});

/**
 * Acarreo de prueba en el cliente del residente.
 *
 * @param  array<string, mixed>  $attributes
 */
function makeHaul(array $attributes = []): Haul
{
    return inTenant(test()->tenant, fn () => Haul::factory()->create(array_merge([
        'site_id' => test()->site->id,
        'truck_id' => test()->truck->id,
        'material_id' => test()->material->id,
    ], $attributes)));
}

it('lista los acarreos con filtros y totales en la zona horaria del cliente', function (): void {
    $this->travelTo('2026-12-06 18:00:00');
    makeHaul(['occurred_at' => now()->subHour(), 'volume' => '14.00']);
    makeHaul(['occurred_at' => now()->subHour(), 'volume' => '7.00', 'flags' => [HaulFlag::OutsideGeofence->value]]);
    makeHaul(['occurred_at' => now()->subDays(20), 'volume' => '3.00']);

    $this->actingAs($this->resident)->get('/acarreos')
        ->assertOk()
        ->assertSee('C-101')
        ->assertSeeInOrder(['2', 'viajes', '21.00', 'm³']);

    $this->actingAs($this->resident)->get('/acarreos?flag=outside_geofence')
        ->assertOk()
        ->assertSeeInOrder(['1', 'viajes', '7.00']);
});

it('muestra el detalle con su historial', function (): void {
    $haul = makeHaul(['notes' => 'Llegó tarde']);

    $this->actingAs($this->resident)->get("/acarreos/{$haul->id}")
        ->assertOk()
        ->assertSee('Banco Norte')
        ->assertSee('Tepetate')
        ->assertSee('Llegó tarde');
});

it('valida y rechaza con motivo, y lo deja en el historial', function (): void {
    $haul = makeHaul();

    $this->actingAs($this->resident)->post("/acarreos/{$haul->id}/validar")->assertRedirect("/acarreos/{$haul->id}");
    expect(inTenant($this->tenant, fn () => $haul->fresh()?->status))->toBe(HaulStatus::Validated);

    $this->actingAs($this->resident)->post("/acarreos/{$haul->id}/rechazar", [])->assertSessionHasErrors('reason');
    $this->actingAs($this->resident)->post("/acarreos/{$haul->id}/rechazar", ['reason' => 'Viaje duplicado'])->assertRedirect();

    $events = inTenant($this->tenant, fn () => HaulEvent::query()->where('haul_id', $haul->id)->orderBy('id')->get());
    expect(inTenant($this->tenant, fn () => $haul->fresh()?->status))->toBe(HaulStatus::Rejected)
        ->and($events->pluck('action')->all())->toBe([HaulEvent::VALIDATED, HaulEvent::REJECTED])
        ->and($events->last()?->reason)->toBe('Viaje duplicado')
        ->and($events->last()?->user_id)->toBe($this->resident->id);
});

it('corrige camión y llenado, recalcula el volumen y guarda antes y después', function (): void {
    $haul = makeHaul(['truck_id' => null, 'truck_tag' => 'ZZ9', 'capacity' => null, 'volume' => null, 'flags' => [HaulFlag::UnknownTag->value]]);
    $carrier = inTenant($this->tenant, fn () => Carrier::factory()->create());
    $truck = inTenant($this->tenant, fn () => Truck::factory()->create(['capacity' => '20.00', 'carrier_id' => $carrier->id]));

    $this->actingAs($this->resident)->post("/acarreos/{$haul->id}/corregir", [
        'truck_id' => $truck->id,
        'material_id' => $this->material->id,
        'fill_percentage' => '50',
        'correction_reason' => 'El tag era del camión nuevo',
    ])->assertRedirect("/acarreos/{$haul->id}");

    $haul = inTenant($this->tenant, fn () => $haul->fresh());
    $event = inTenant($this->tenant, fn () => HaulEvent::query()->where('action', HaulEvent::CORRECTED)->sole());

    expect($haul?->truck_id)->toBe($truck->id)
        ->and($haul?->carrier_id)->toBe($carrier->id)
        ->and($haul?->volume)->toBe('10.00')
        ->and($haul?->flags)->toBeNull()
        ->and($haul?->truck_tag)->toBe('ZZ9')
        ->and($event->before)->toHaveKey('truck_id')
        ->and($event->before['truck_id'] ?? null)->toBeNull()
        ->and($event->after['truck_id'] ?? null)->toBe($truck->id)
        ->and($event->reason)->toBe('El tag era del camión nuevo');
});

it('no modifica un acarreo que ya está en un corte', function (): void {
    $settlement = inTenant($this->tenant, fn () => Settlement::query()->create([
        'number' => 1,
        'period_from' => '2026-12-01',
        'period_to' => '2026-12-07',
        'status' => SettlementStatus::Draft,
        'trips' => 1,
        'volume' => '14.000',
        'gross_amount' => '100.00',
        'net_amount' => '100.00',
        'generated_by' => $this->resident->id,
    ]));
    $haul = makeHaul(['settlement_id' => $settlement->id]);

    $this->actingAs($this->resident)->post("/acarreos/{$haul->id}/validar")->assertForbidden();
    $this->actingAs($this->resident)->post("/acarreos/{$haul->id}/rechazar", ['reason' => 'No aplica'])->assertForbidden();

    expect(inTenant($this->tenant, fn () => $haul->fresh()?->status))->toBe(HaulStatus::Pending);
});

it('valida varios a la vez solo los pendientes del cliente', function (): void {
    $a = makeHaul();
    $b = makeHaul(['status' => HaulStatus::Rejected]);
    $foreign = inTenant(Tenant::factory()->create(), fn () => Haul::factory()->create());

    $this->actingAs($this->resident)->post('/acarreos/validar', ['hauls' => [$a->id, $b->id, $foreign->id]])
        ->assertSessionHas('status', 'Se validó 1 acarreo.');

    expect(inTenant($this->tenant, fn () => $b->fresh()?->status))->toBe(HaulStatus::Rejected)
        ->and(inTenant($foreign->tenant, fn () => $foreign->fresh()?->status))->toBe(HaulStatus::Pending);
});

it('no deja revisar a quien solo consulta y da 404 con acarreos de otro cliente', function (): void {
    $viewer = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Viewer)->create();
    assignSites($viewer, $this->site);
    $haul = makeHaul();
    $foreign = inTenant(Tenant::factory()->create(), fn () => Haul::factory()->create());

    $this->actingAs($viewer)->get("/acarreos/{$haul->id}")->assertOk()->assertDontSee('Guardar corrección');
    $this->actingAs($viewer)->post("/acarreos/{$haul->id}/validar")->assertForbidden();
    $this->actingAs($this->resident)->get("/acarreos/{$foreign->id}")->assertNotFound();
    $this->actingAs($this->resident)->post("/acarreos/{$foreign->id}/validar")->assertNotFound();
});

it('limita al checador a lo que capturó hoy y al transportista a sus camiones', function (): void {
    $this->travelTo('2026-12-06 18:00:00');
    $checker = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Checker)->create();
    $carrierUser = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Carrier)->create();
    $carrier = inTenant($this->tenant, fn () => Carrier::factory()->create(['user_id' => $carrierUser->id]));

    $mineToday = makeHaul(['user_id' => $checker->id, 'occurred_at' => now()->subHour()]);
    $mineOld = makeHaul(['user_id' => $checker->id, 'occurred_at' => now()->subDays(2)]);
    $ofCarrier = makeHaul(['carrier_id' => $carrier->id, 'occurred_at' => now()->subHour()]);

    $this->actingAs($checker)->get("/acarreos/{$mineToday->id}")->assertOk();
    $this->actingAs($checker)->get("/acarreos/{$mineOld->id}")->assertForbidden();
    $this->actingAs($checker)->get("/acarreos/{$ofCarrier->id}")->assertForbidden();
    $this->actingAs($carrierUser)->get("/acarreos/{$ofCarrier->id}")->assertOk();
    $this->actingAs($carrierUser)->get("/acarreos/{$mineToday->id}")->assertForbidden();
});
