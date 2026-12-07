<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditEntry;
use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Driver;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Hauls\Enums\HaulStatus;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Settlements\Actions\GenerateSettlement;
use App\Domain\Settlements\Enums\RateUnit;
use App\Domain\Settlements\Enums\SettlementStatus;
use App\Domain\Settlements\Models\Rate;
use App\Domain\Settlements\Models\Settlement;
use App\Domain\Settlements\Models\SettlementDeduction;
use App\Domain\Settlements\Models\SettlementLine;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;

/*
| Cortes por periodo y transportista o chofer (COR-02).
| Periodo de prueba: 1 al 7 de diciembre de 2026, hora de Ciudad de México (UTC−6).
*/

beforeEach(function (): void {
    $this->finance = User::factory()->withRole(DefaultRole::Finance)->create();
    $this->tenant = $this->finance->tenant;

    [$this->site, $this->carrier, $this->material, $this->rate] = inTenant($this->tenant, function (): array {
        $carrier = Carrier::factory()->create(['name' => 'Fletes del Bajío']);

        return [
            Site::factory()->create(),
            $carrier,
            Material::factory()->create(),
            Rate::factory()->create([
                'carrier_id' => $carrier->id,
                'unit' => RateUnit::CubicMeter,
                'price' => '85.00',
                'valid_from' => '2026-01-01',
            ]),
        ];
    });
});

/**
 * Acarreo validado del transportista de prueba.
 *
 * @param  array<string, mixed>  $attributes
 */
function settlementHaul(array $attributes = []): Haul
{
    return inTenant(test()->tenant, fn () => Haul::factory()->create(array_merge([
        'site_id' => test()->site->id,
        'carrier_id' => test()->carrier->id,
        'material_id' => test()->material->id,
        'volume' => '14.00',
        'status' => HaulStatus::Validated,
        'occurred_at' => '2026-12-02 18:00:00',
    ], $attributes)));
}

/**
 * Genera un corte del transportista de prueba con la Action, sin pasar por HTTP.
 */
function generateCarrierSettlement(?int $carrierId = null): Settlement
{
    return inTenant(test()->tenant, fn () => app(GenerateSettlement::class)->handle(
        test()->finance,
        $carrierId ?? test()->carrier->id,
        null,
        '2026-12-01',
        '2026-12-07',
    ));
}

/**
 * Administrador del cliente de prueba, con 2FA activo (se le exige al rol).
 */
function settlementAdmin(): User
{
    return User::factory()->forTenant(test()->tenant)->withRole(DefaultRole::Admin)->create([
        'two_factor_secret' => encrypt('SECRETO'),
        'two_factor_recovery_codes' => encrypt(json_encode(['codigo-1'])),
        'two_factor_confirmed_at' => now(),
    ]);
}

/**
 * Vuelve a leer el corte dentro del cliente de prueba.
 */
function reloadSettlement(Settlement $settlement): Settlement
{
    return inTenant(test()->tenant, fn () => Settlement::query()->findOrFail($settlement->id));
}

/**
 * Datos del formulario para generar un corte.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function settlementForm(array $overrides = []): array
{
    return array_merge([
        'payee' => 'carrier',
        'carrier_id' => test()->carrier->id,
        'period_from' => '2026-12-01',
        'period_to' => '2026-12-07',
    ], $overrides);
}

it('genera un corte en borrador con los acarreos validados del periodo', function (): void {
    $a = settlementHaul();
    $b = settlementHaul(['volume' => '10.50', 'occurred_at' => '2026-12-03 15:00:00']);
    $pending = settlementHaul(['status' => HaulStatus::Pending]);
    $rejected = settlementHaul(['status' => HaulStatus::Rejected]);
    $otherCarrier = settlementHaul(['carrier_id' => inTenant($this->tenant, fn () => Carrier::factory()->create())->id]);
    // 1 de diciembre 05:00 UTC es todavía 30 de noviembre en Ciudad de México.
    $beforePeriod = settlementHaul(['occurred_at' => '2026-12-01 05:00:00']);
    // 8 de diciembre 05:59 UTC es todavía 7 de diciembre: sí entra.
    $lastNight = settlementHaul(['volume' => '2.00', 'occurred_at' => '2026-12-08 05:59:00']);

    $response = $this->actingAs($this->finance)->post('/cortes', settlementForm());

    $settlement = inTenant($this->tenant, fn () => Settlement::query()->sole());
    $response->assertRedirect("/cortes/{$settlement->id}");

    expect($settlement->status)->toBe(SettlementStatus::Draft)
        ->and($settlement->number)->toBe(1)
        ->and($settlement->folio())->toBe('C-0001')
        ->and($settlement->trips)->toBe(3)
        ->and($settlement->volume)->toBe('26.500')
        ->and($settlement->gross_amount)->toBe('2252.50')
        ->and($settlement->deductions_amount)->toBe('0.00')
        ->and($settlement->net_amount)->toBe('2252.50')
        ->and($settlement->generated_by)->toBe($this->finance->id);

    $lines = inTenant($this->tenant, fn () => $settlement->lines()->orderBy('id')->get());
    expect($lines->pluck('haul_id')->all())->toBe([$a->id, $b->id, $lastNight->id])
        ->and($lines[1]->amount)->toBe('892.50')
        ->and($lines[1]->unit)->toBe(RateUnit::CubicMeter)
        ->and($lines[1]->unit_price)->toBe('85.00')
        ->and($lines[1]->rate_id)->toBe($this->rate->id);

    $linked = inTenant($this->tenant, fn () => Haul::query()->where('settlement_id', $settlement->id)->pluck('id')->sort()->values()->all());
    expect($linked)->toBe(collect([$a->id, $b->id, $lastNight->id])->sort()->values()->all());

    foreach ([$pending, $rejected, $otherCarrier, $beforePeriod] as $left) {
        expect(inTenant($this->tenant, fn () => $left->fresh())?->settlement_id)->toBeNull();
    }

    expect(AuditEntry::query()->where('event', 'settlement_generated')->exists())->toBeTrue();

    $this->actingAs($this->finance)->get("/cortes/{$settlement->id}")
        ->assertOk()
        ->assertSee('C-0001')
        ->assertSee('Fletes del Bajío')
        ->assertSee('$2,252.50', false)
        ->assertSee('1 acarreo(s) de este periodo por validar', false);
});

it('congela tarifa e importe: cambiar la tarifa después no altera el corte', function (): void {
    settlementHaul();
    $settlement = generateCarrierSettlement();

    inTenant($this->tenant, fn () => $this->rate->update(['price' => '120.00']));

    $line = inTenant($this->tenant, fn () => $settlement->lines()->sole());
    expect($line->unit_price)->toBe('85.00')
        ->and($line->amount)->toBe('1190.00')
        ->and(inTenant($this->tenant, fn () => $settlement->fresh())?->gross_amount)->toBe('1190.00');
});

it('no mete un acarreo en dos cortes', function (): void {
    settlementHaul();
    generateCarrierSettlement();

    $this->actingAs($this->finance)
        ->from('/cortes/generar')
        ->post('/cortes', settlementForm())
        ->assertRedirect('/cortes/generar')
        ->assertSessionHasErrors(['period_from' => 'No hay acarreos validados sin corte en ese periodo. Revisa las fechas o valida los acarreos pendientes.']);

    expect(inTenant($this->tenant, fn () => Settlement::query()->count()))->toBe(1);
});

it('no genera el corte si a un acarreo le falta tarifa, y dice cuál', function (): void {
    $noRate = inTenant($this->tenant, fn () => Carrier::factory()->create());
    $haul = settlementHaul(['carrier_id' => $noRate->id]);

    $this->actingAs($this->finance)
        ->post('/cortes', settlementForm(['carrier_id' => $noRate->id]))
        ->assertSessionHasErrors('period_from');

    $error = session('errors')->first('period_from');
    expect($error)->toContain("Acarreo {$haul->id}")
        ->and($error)->toContain('Ninguna tarifa le aplica.')
        ->and(inTenant($this->tenant, fn () => Settlement::query()->count()))->toBe(0)
        ->and(inTenant($this->tenant, fn () => SettlementLine::query()->count()))->toBe(0)
        ->and(inTenant($this->tenant, fn () => $haul->fresh())?->settlement_id)->toBeNull();
});

it('genera el corte de un chofer', function (): void {
    $driver = inTenant($this->tenant, fn () => Driver::factory()->create(['name' => 'Juan Pérez']));
    inTenant($this->tenant, fn () => Rate::factory()->create([
        'unit' => RateUnit::Trip,
        'price' => '500.00',
        'valid_from' => '2026-01-01',
    ]));
    settlementHaul(['carrier_id' => null, 'driver_id' => $driver->id]);
    settlementHaul(['carrier_id' => null, 'driver_id' => $driver->id, 'occurred_at' => '2026-12-04 12:00:00']);

    $this->actingAs($this->finance)
        ->post('/cortes', settlementForm(['payee' => 'driver', 'driver_id' => $driver->id, 'carrier_id' => null]))
        ->assertSessionHasNoErrors();

    $settlement = inTenant($this->tenant, fn () => Settlement::query()->sole());
    expect($settlement->driver_id)->toBe($driver->id)
        ->and($settlement->carrier_id)->toBeNull()
        ->and($settlement->trips)->toBe(2)
        ->and($settlement->gross_amount)->toBe('1000.00')
        ->and($settlement->payeeName())->toBe('Juan Pérez');
});

it('aplica y quita descuentos, sin dejar el neto negativo', function (): void {
    settlementHaul();
    $settlement = generateCarrierSettlement();

    $this->actingAs($this->finance)
        ->post("/cortes/{$settlement->id}/descuentos", ['concept' => 'Anticipo', 'amount' => '200.50'])
        ->assertRedirect("/cortes/{$settlement->id}");

    $settlement = reloadSettlement($settlement);
    expect($settlement->deductions_amount)->toBe('200.50')
        ->and($settlement->net_amount)->toBe('989.50');

    $this->actingAs($this->finance)
        ->post("/cortes/{$settlement->id}/descuentos", ['concept' => 'Diésel', 'amount' => '989.51'])
        ->assertSessionHasErrors('amount');

    $this->actingAs($this->finance)
        ->post("/cortes/{$settlement->id}/descuentos", ['concept' => 'Diésel', 'amount' => '-5'])
        ->assertSessionHasErrors('amount');

    $deduction = inTenant($this->tenant, fn () => SettlementDeduction::query()->sole());
    $this->actingAs($this->finance)
        ->delete("/cortes/{$settlement->id}/descuentos/{$deduction->id}")
        ->assertRedirect("/cortes/{$settlement->id}");

    $settlement = reloadSettlement($settlement);
    expect($settlement->deductions_amount)->toBe('0.00')
        ->and($settlement->net_amount)->toBe('1190.00')
        ->and(AuditEntry::query()->where('event', 'settlement_deduction_added')->exists())->toBeTrue()
        ->and(AuditEntry::query()->where('event', 'settlement_deduction_removed')->exists())->toBeTrue();
});

it('descarta un borrador, libera sus acarreos y ya no deja cambiarlo', function (): void {
    $haul = settlementHaul();
    $settlement = generateCarrierSettlement();

    $this->actingAs($this->finance)
        ->post("/cortes/{$settlement->id}/cancelar", [])
        ->assertSessionHasErrors('reason');

    $this->actingAs($this->finance)
        ->post("/cortes/{$settlement->id}/cancelar", ['reason' => 'Faltaban acarreos por validar'])
        ->assertRedirect("/cortes/{$settlement->id}");

    $settlement = reloadSettlement($settlement);
    expect($settlement->status)->toBe(SettlementStatus::Cancelled)
        ->and($settlement->cancelled_by)->toBe($this->finance->id)
        ->and($settlement->cancel_reason)->toBe('Faltaban acarreos por validar')
        ->and(inTenant($this->tenant, fn () => $haul->fresh())?->settlement_id)->toBeNull()
        ->and(inTenant($this->tenant, fn () => $settlement->lines()->count()))->toBe(1)
        ->and(AuditEntry::query()->where('event', 'settlement_discarded')->exists())->toBeTrue();

    $this->actingAs($this->finance)
        ->post("/cortes/{$settlement->id}/descuentos", ['concept' => 'Anticipo', 'amount' => '10'])
        ->assertForbidden();

    // El acarreo liberado entra en el siguiente corte, con el siguiente folio.
    $again = generateCarrierSettlement();
    expect($again->number)->toBe(2)
        ->and(inTenant($this->tenant, fn () => $haul->fresh())?->settlement_id)->toBe($again->id);
});

it('bloquea correcciones a un acarreo que está en un corte', function (): void {
    $haul = settlementHaul();
    generateCarrierSettlement();
    $admin = settlementAdmin();

    $this->actingAs($admin)
        ->post("/acarreos/{$haul->id}/rechazar", ['reason' => 'Prueba'])
        ->assertForbidden();

    expect(inTenant($this->tenant, fn () => $haul->fresh())?->status)->toBe(HaulStatus::Validated);
});

it('valida a quién se le paga y el largo del periodo', function (): void {
    $foreignCarrier = inTenant(Tenant::factory()->create(), fn () => Carrier::factory()->create());

    $this->actingAs($this->finance)
        ->post('/cortes', settlementForm(['carrier_id' => $foreignCarrier->id]))
        ->assertSessionHasErrors('carrier_id');

    $this->actingAs($this->finance)
        ->post('/cortes', settlementForm(['period_from' => '2026-12-07', 'period_to' => '2026-12-01']))
        ->assertSessionHasErrors('period_to');

    $this->actingAs($this->finance)
        ->post('/cortes', settlementForm(['period_from' => '2026-01-01', 'period_to' => '2026-12-31']))
        ->assertSessionHasErrors('period_to');

    $this->actingAs($this->finance)
        ->post('/cortes', settlementForm(['payee' => 'driver']))
        ->assertSessionHasErrors('driver_id');
});

it('deja ver cortes al gerente pero no generarlos, y los niega a los demás roles', function (): void {
    settlementHaul();
    $settlement = generateCarrierSettlement();

    $manager = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::OperationsManager)->create();
    $this->actingAs($manager)->get('/cortes')->assertOk()->assertSee('C-0001');
    $this->actingAs($manager)->get("/cortes/{$settlement->id}")->assertOk()->assertDontSee('Descartar corte');
    $this->actingAs($manager)->get('/cortes/generar')->assertForbidden();
    $this->actingAs($manager)->post('/cortes', settlementForm())->assertForbidden();
    $this->actingAs($manager)
        ->post("/cortes/{$settlement->id}/descuentos", ['concept' => 'Anticipo', 'amount' => '10'])
        ->assertForbidden();
    $this->actingAs($manager)
        ->post("/cortes/{$settlement->id}/cancelar", ['reason' => 'x'])
        ->assertForbidden();

    foreach ([DefaultRole::Resident, DefaultRole::Checker, DefaultRole::Viewer] as $role) {
        $user = User::factory()->forTenant($this->tenant)->withRole($role)->create();
        $this->actingAs($user)->get('/cortes')->assertForbidden();
        $this->actingAs($user)->get("/cortes/{$settlement->id}")->assertForbidden();
    }

    // Transportista y chofer entran a su portal (COR-04), pero un borrador no lo ven.
    foreach ([DefaultRole::Carrier, DefaultRole::Driver] as $role) {
        $user = User::factory()->forTenant($this->tenant)->withRole($role)->create();
        $this->actingAs($user)->get('/cortes')->assertOk()->assertDontSee('C-0001');
        $this->actingAs($user)->get("/cortes/{$settlement->id}")->assertForbidden();
    }

    $admin = settlementAdmin();
    $this->actingAs($admin)->get('/cortes/generar')->assertOk();
});

it('da 404 con cortes y descuentos de otro cliente', function (): void {
    $other = User::factory()->withRole(DefaultRole::Finance)->create();
    $foreign = inTenant($other->tenant, function () use ($other): Settlement {
        $settlement = Settlement::query()->create([
            'number' => 1,
            'carrier_id' => Carrier::factory()->create()->id,
            'period_from' => '2026-12-01',
            'period_to' => '2026-12-07',
            'status' => SettlementStatus::Draft,
            'trips' => 0,
            'volume' => '0',
            'gross_amount' => '100.00',
            'net_amount' => '100.00',
            'generated_by' => $other->id,
        ]);
        SettlementDeduction::query()->create([
            'settlement_id' => $settlement->id, 'concept' => 'Ajeno', 'amount' => '1.00', 'user_id' => $other->id,
        ]);

        return $settlement;
    });
    $foreignDeduction = inTenant($other->tenant, fn () => SettlementDeduction::query()->sole());

    $this->actingAs($this->finance)->get("/cortes/{$foreign->id}")->assertNotFound();
    $this->actingAs($this->finance)
        ->post("/cortes/{$foreign->id}/cancelar", ['reason' => 'x'])
        ->assertNotFound();
    $this->actingAs($this->finance)
        ->post("/cortes/{$foreign->id}/descuentos", ['concept' => 'x', 'amount' => '1'])
        ->assertNotFound();

    // Un descuento ajeno colgado de un corte propio tampoco se alcanza.
    settlementHaul();
    $own = generateCarrierSettlement();
    $this->actingAs($this->finance)
        ->delete("/cortes/{$own->id}/descuentos/{$foreignDeduction->id}")
        ->assertNotFound();

    expect(inTenant($other->tenant, fn () => SettlementDeduction::query()->count()))->toBe(1);
});
