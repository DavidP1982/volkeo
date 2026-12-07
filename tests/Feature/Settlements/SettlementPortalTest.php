<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditEntry;
use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Driver;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Hauls\Enums\HaulStatus;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Settlements\Actions\GenerateSettlement;
use App\Domain\Settlements\Enums\RateUnit;
use App\Domain\Settlements\Enums\SettlementStatus;
use App\Domain\Settlements\Exports\SettlementExport;
use App\Domain\Settlements\Models\Rate;
use App\Domain\Settlements\Models\Settlement;
use App\Models\User;
use Maatwebsite\Excel\Facades\Excel;

/*
| Relación de pago en Excel y PDF, y portal del transportista y chofer (COR-04).
*/

beforeEach(function (): void {
    $this->finance = User::factory()->withRole(DefaultRole::Finance)->create();
    $this->tenant = $this->finance->tenant;

    [$this->site, $this->carrier, $this->otherCarrier, $this->driver] = inTenant($this->tenant, function (): array {
        Rate::factory()->create(['unit' => RateUnit::Trip, 'price' => '500.00', 'valid_from' => '2026-01-01']);

        return [
            Site::factory()->create(),
            Carrier::factory()->create(['name' => 'Fletes del Bajío']),
            Carrier::factory()->create(['name' => 'Acarreos Norte']),
            Driver::factory()->create(['name' => 'Juan Pérez']),
        ];
    });

    $this->carrierUser = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Carrier)->create();
    $this->driverUser = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Driver)->create();
});

/**
 * Corte con un acarreo, en el estatus indicado. El estatus se fija directo:
 * el flujo ya se prueba en SettlementWorkflowTest.
 */
function portalSettlement(?int $carrierId, ?int $driverId, SettlementStatus $status, string $day = '2026-12-02'): Settlement
{
    return inTenant(test()->tenant, function () use ($carrierId, $driverId, $status, $day): Settlement {
        Haul::factory()->create([
            'site_id' => test()->site->id,
            'carrier_id' => $carrierId,
            'driver_id' => $driverId,
            'status' => HaulStatus::Validated,
            'occurred_at' => "{$day} 18:00:00",
        ]);

        $settlement = app(GenerateSettlement::class)->handle(test()->finance, $carrierId, $driverId, $day, $day);
        Settlement::query()->whereKey($settlement->id)->update(['status' => $status->value]);

        return Settlement::query()->findOrFail($settlement->id);
    });
}

function linkPortal(User $user, ?Carrier $carrier = null, ?Driver $driver = null): void
{
    inTenant(test()->tenant, function () use ($user, $carrier, $driver): void {
        $carrier?->forceFill(['user_id' => $user->id])->save();
        $driver?->forceFill(['user_id' => $user->id])->save();
    });
}

it('liga un usuario a su transportista desde la pantalla de usuarios', function (): void {
    $admin = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Admin)->create([
        'two_factor_secret' => encrypt('SECRETO'),
        'two_factor_recovery_codes' => encrypt(json_encode(['codigo-1'])),
        'two_factor_confirmed_at' => now(),
    ]);

    $this->actingAs($admin)->get("/usuarios/{$this->carrierUser->id}/editar")->assertOk()->assertSee('Portal del transportista o chofer');

    $this->actingAs($admin)
        ->put("/usuarios/{$this->carrierUser->id}/portal", ['carrier_id' => $this->carrier->id])
        ->assertRedirect("/usuarios/{$this->carrierUser->id}/editar");

    expect(inTenant($this->tenant, fn () => $this->carrier->fresh())?->user_id)->toBe($this->carrierUser->id)
        ->and(AuditEntry::query()->where('event', 'user_portal_linked')->exists())->toBeTrue();

    // Cambiarlo a otro transportista libera el anterior.
    $this->actingAs($admin)->put("/usuarios/{$this->carrierUser->id}/portal", ['carrier_id' => $this->otherCarrier->id]);
    expect(inTenant($this->tenant, fn () => $this->carrier->fresh())?->user_id)->toBeNull()
        ->and(inTenant($this->tenant, fn () => $this->otherCarrier->fresh())?->user_id)->toBe($this->carrierUser->id);

    // Un transportista de otro cliente no se acepta, y finanzas no administra usuarios.
    $foreign = inTenant(App\Domain\Tenants\Models\Tenant::factory()->create(), fn () => Carrier::factory()->create());
    $this->actingAs($admin)->put("/usuarios/{$this->carrierUser->id}/portal", ['carrier_id' => $foreign->id])->assertSessionHasErrors('carrier_id');
    $this->actingAs($this->finance)->put("/usuarios/{$this->carrierUser->id}/portal", ['carrier_id' => $this->carrier->id])->assertForbidden();
});

it('muestra al transportista solo sus cortes autorizados o pagados', function (): void {
    linkPortal($this->carrierUser, carrier: $this->carrier);
    $authorized = portalSettlement($this->carrier->id, null, SettlementStatus::Authorized, '2026-12-02');
    $paid = portalSettlement($this->carrier->id, null, SettlementStatus::Paid, '2026-12-03');
    $draft = portalSettlement($this->carrier->id, null, SettlementStatus::Draft, '2026-12-04');
    $others = portalSettlement($this->otherCarrier->id, null, SettlementStatus::Authorized, '2026-12-02');

    $this->actingAs($this->carrierUser)->get('/cortes')
        ->assertOk()
        ->assertSee($authorized->folio())
        ->assertSee($paid->folio())
        ->assertDontSee($draft->folio())
        ->assertDontSee($others->folio())
        ->assertDontSee('Generar corte');

    $this->actingAs($this->carrierUser)->get("/cortes/{$authorized->id}")
        ->assertOk()
        ->assertSee('Fletes del Bajío')
        ->assertDontSee('Marcar como pagado')
        ->assertDontSee('Cancelar corte');
    $this->actingAs($this->carrierUser)->get("/cortes/{$draft->id}")->assertForbidden();
    $this->actingAs($this->carrierUser)->get("/cortes/{$others->id}")->assertForbidden();
    $this->actingAs($this->carrierUser)->post("/cortes/{$authorized->id}/pagar")->assertForbidden();
});

it('no muestra cortes al transportista que no está ligado', function (): void {
    $authorized = portalSettlement($this->carrier->id, null, SettlementStatus::Authorized);

    $this->actingAs($this->carrierUser)->get('/cortes')->assertOk()->assertDontSee($authorized->folio());
    $this->actingAs($this->carrierUser)->get("/cortes/{$authorized->id}")->assertForbidden();
});

it('muestra al chofer sus cortes', function (): void {
    linkPortal($this->driverUser, driver: $this->driver);
    $own = portalSettlement(null, $this->driver->id, SettlementStatus::Paid);

    $this->actingAs($this->driverUser)->get('/cortes')->assertOk()->assertSee($own->folio());
    $this->actingAs($this->driverUser)->get("/cortes/{$own->id}")->assertOk()->assertSee('Juan Pérez');
    // El chofer no tiene permiso de exportar.
    $this->actingAs($this->driverUser)->get("/cortes/{$own->id}/pdf")->assertForbidden();
});

it('descarga la relación de pago en Excel con el detalle y los totales', function (): void {
    Excel::fake();
    linkPortal($this->carrierUser, carrier: $this->carrier);
    $settlement = portalSettlement($this->carrier->id, null, SettlementStatus::Authorized);

    $this->actingAs($this->finance)->get("/cortes/{$settlement->id}/excel")->assertOk();

    Excel::assertDownloaded('corte-C-0001.xlsx', function (SettlementExport $export): bool {
        $rows = $export->array();
        $net = collect($rows)->first(fn (array $row): bool => ($row[8] ?? null) === 'Neto a pagar');

        return $rows[1] === ['Transportista', 'Fletes del Bajío']
            && $net !== null && $net[9] === 500.0;
    });

    // El transportista ligado también la descarga.
    $this->actingAs($this->carrierUser)->get("/cortes/{$settlement->id}/excel")->assertOk();

    expect(AuditEntry::query()->where('event', 'settlement_exported')->count())->toBe(2);
});

it('descarga la relación de pago en PDF', function (): void {
    $settlement = portalSettlement($this->carrier->id, null, SettlementStatus::Paid);

    $this->actingAs($this->finance)->get("/cortes/{$settlement->id}/pdf")
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});

it('da 404 al exportar un corte de otro cliente', function (): void {
    $settlement = portalSettlement($this->carrier->id, null, SettlementStatus::Paid);
    $other = User::factory()->withRole(DefaultRole::Finance)->create();

    $this->actingAs($other)->get("/cortes/{$settlement->id}/excel")->assertNotFound();
    $this->actingAs($other)->get("/cortes/{$settlement->id}/pdf")->assertNotFound();
});
