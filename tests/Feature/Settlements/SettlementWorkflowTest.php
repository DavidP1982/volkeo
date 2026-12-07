<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditEntry;
use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Hauls\Enums\HaulStatus;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Settlements\Actions\GenerateSettlement;
use App\Domain\Settlements\Enums\RateUnit;
use App\Domain\Settlements\Enums\SettlementStatus;
use App\Domain\Settlements\Models\Rate;
use App\Domain\Settlements\Models\Settlement;
use App\Models\User;
use PragmaRX\Google2FA\Google2FA;

/*
| Flujo del corte: borrador → revisado → autorizado → pagado, o cancelado (COR-03).
| Quien genera un corte no lo autoriza, salvo un único administrador con 2FA.
*/

const WORKFLOW_TOTP_SECRET = 'JBSWY3DPEHPK3PXP';

beforeEach(function (): void {
    $this->finance = User::factory()->withRole(DefaultRole::Finance)->create();
    $this->tenant = $this->finance->tenant;
    $this->admin = workflowAdmin();

    [$this->site, $this->carrier] = inTenant($this->tenant, function (): array {
        $carrier = Carrier::factory()->create();
        Rate::factory()->create(['carrier_id' => $carrier->id, 'unit' => RateUnit::Trip, 'price' => '500.00', 'valid_from' => '2026-01-01']);

        return [Site::factory()->create(), $carrier];
    });

    $this->haul = inTenant($this->tenant, fn () => Haul::factory()->create([
        'site_id' => $this->site->id,
        'carrier_id' => $this->carrier->id,
        'status' => HaulStatus::Validated,
        'occurred_at' => '2026-12-02 18:00:00',
    ]));
});

/**
 * Administrador del cliente de prueba con 2FA confirmado.
 */
function workflowAdmin(): User
{
    return User::factory()->forTenant(test()->tenant)->withRole(DefaultRole::Admin)->create([
        'two_factor_secret' => encrypt(WORKFLOW_TOTP_SECRET),
        'two_factor_recovery_codes' => encrypt(json_encode(['codigo-1'])),
        'two_factor_confirmed_at' => now(),
    ]);
}

/**
 * Corte del transportista de prueba generado por $by (finanzas por omisión).
 */
function workflowSettlement(?User $by = null): Settlement
{
    return inTenant(test()->tenant, fn () => app(GenerateSettlement::class)->handle(
        $by ?? test()->finance,
        test()->carrier->id,
        null,
        '2026-12-01',
        '2026-12-07',
    ));
}

function workflowReload(Settlement $settlement): Settlement
{
    return inTenant(test()->tenant, fn () => Settlement::query()->findOrFail($settlement->id));
}

it('recorre borrador, revisado, autorizado y pagado registrando quién hizo cada paso', function (): void {
    $settlement = workflowSettlement();

    $this->actingAs($this->finance)->post("/cortes/{$settlement->id}/revisar")->assertRedirect("/cortes/{$settlement->id}");
    $settlement = workflowReload($settlement);
    expect($settlement->status)->toBe(SettlementStatus::Reviewed)
        ->and($settlement->reviewed_by)->toBe($this->finance->id);

    // Revisado ya no admite descuentos.
    $this->actingAs($this->finance)
        ->post("/cortes/{$settlement->id}/descuentos", ['concept' => 'Anticipo', 'amount' => '10'])
        ->assertForbidden();

    // Finanzas no autoriza.
    $this->actingAs($this->finance)->post("/cortes/{$settlement->id}/autorizar")->assertForbidden();

    $this->actingAs($this->admin)->post("/cortes/{$settlement->id}/autorizar")->assertRedirect("/cortes/{$settlement->id}");
    $settlement = workflowReload($settlement);
    expect($settlement->status)->toBe(SettlementStatus::Authorized)
        ->and($settlement->authorized_by)->toBe($this->admin->id)
        ->and($settlement->authorized_at)->not->toBeNull();

    $this->actingAs($this->finance)
        ->post("/cortes/{$settlement->id}/pagar", ['payment_reference' => 'SPEI 123456'])
        ->assertRedirect("/cortes/{$settlement->id}");
    $settlement = workflowReload($settlement);
    expect($settlement->status)->toBe(SettlementStatus::Paid)
        ->and($settlement->paid_by)->toBe($this->finance->id)
        ->and($settlement->payment_reference)->toBe('SPEI 123456');

    foreach (['settlement_reviewed', 'settlement_authorized', 'settlement_paid'] as $event) {
        expect(AuditEntry::query()->where('event', $event)->exists())->toBeTrue();
    }

    $this->actingAs($this->finance)->get("/cortes/{$settlement->id}")
        ->assertOk()
        ->assertSee('SPEI 123456')
        ->assertSee($this->admin->name);

    // Pagado es definitivo: ni se cancela ni se vuelve a pagar.
    $this->actingAs($this->admin)->post("/cortes/{$settlement->id}/cancelar", ['reason' => 'Error'])->assertForbidden();
    $this->actingAs($this->admin)->post("/cortes/{$settlement->id}/pagar")->assertForbidden();
    expect(inTenant($this->tenant, fn () => $this->haul->fresh())?->settlement_id)->toBe($settlement->id);
});

it('no deja saltarse pasos', function (): void {
    $settlement = workflowSettlement();

    $this->actingAs($this->admin)->post("/cortes/{$settlement->id}/autorizar")->assertForbidden();
    $this->actingAs($this->finance)->post("/cortes/{$settlement->id}/pagar")->assertForbidden();

    expect(workflowReload($settlement)->status)->toBe(SettlementStatus::Draft);
});

it('regresa un revisado a borrador con motivo', function (): void {
    $settlement = workflowSettlement();
    $this->actingAs($this->finance)->post("/cortes/{$settlement->id}/revisar");

    $this->actingAs($this->finance)->post("/cortes/{$settlement->id}/reabrir", [])->assertSessionHasErrors('reason');
    $this->actingAs($this->finance)
        ->post("/cortes/{$settlement->id}/reabrir", ['reason' => 'Falta el anticipo'])
        ->assertRedirect("/cortes/{$settlement->id}");

    $settlement = workflowReload($settlement);
    expect($settlement->status)->toBe(SettlementStatus::Draft)
        ->and($settlement->reviewed_by)->toBeNull()
        ->and(AuditEntry::query()->where('event', 'settlement_reopened')->exists())->toBeTrue();

    $this->actingAs($this->finance)
        ->post("/cortes/{$settlement->id}/descuentos", ['concept' => 'Anticipo', 'amount' => '100'])
        ->assertRedirect("/cortes/{$settlement->id}");
});

it('no deja que quien generó el corte lo autorice si hay otro administrador', function (): void {
    workflowAdmin();
    $settlement = workflowSettlement($this->admin);
    $this->actingAs($this->admin)->post("/cortes/{$settlement->id}/revisar");

    $this->actingAs($this->admin)
        ->post("/cortes/{$settlement->id}/autorizar", ['code' => (new Google2FA)->getCurrentOtp(WORKFLOW_TOTP_SECRET)])
        ->assertSessionHasErrors('settlement');

    expect(workflowReload($settlement)->status)->toBe(SettlementStatus::Reviewed);
});

it('deja autorizar al único administrador que generó el corte solo con un código 2FA válido', function (): void {
    $settlement = workflowSettlement($this->admin);
    $this->actingAs($this->admin)->post("/cortes/{$settlement->id}/revisar");

    $this->actingAs($this->admin)->get("/cortes/{$settlement->id}")->assertSee('Código de tu app de autenticación');

    $this->actingAs($this->admin)->post("/cortes/{$settlement->id}/autorizar")->assertSessionHasErrors('code');
    $this->actingAs($this->admin)->post("/cortes/{$settlement->id}/autorizar", ['code' => '000000'])->assertSessionHasErrors('code');
    expect(workflowReload($settlement)->status)->toBe(SettlementStatus::Reviewed);

    $this->actingAs($this->admin)
        ->post("/cortes/{$settlement->id}/autorizar", ['code' => (new Google2FA)->getCurrentOtp(WORKFLOW_TOTP_SECRET)])
        ->assertSessionHasNoErrors();

    $settlement = workflowReload($settlement);
    expect($settlement->status)->toBe(SettlementStatus::Authorized)
        ->and(AuditEntry::query()->where('event', 'settlement_authorized')->latest('id')->first()?->properties['self_authorized_with_2fa'] ?? null)->toBeTrue();
});

it('cancela un corte autorizado, libera los acarreos y permite generar otro', function (): void {
    $settlement = workflowSettlement();
    $this->actingAs($this->finance)->post("/cortes/{$settlement->id}/revisar");
    $this->actingAs($this->admin)->post("/cortes/{$settlement->id}/autorizar");

    // Finanzas no cancela un autorizado.
    $this->actingAs($this->finance)->post("/cortes/{$settlement->id}/cancelar", ['reason' => 'Error'])->assertForbidden();

    $this->actingAs($this->admin)
        ->post("/cortes/{$settlement->id}/cancelar", ['reason' => 'Tarifa equivocada'])
        ->assertRedirect("/cortes/{$settlement->id}");

    $settlement = workflowReload($settlement);
    expect($settlement->status)->toBe(SettlementStatus::Cancelled)
        ->and($settlement->cancel_reason)->toBe('Tarifa equivocada')
        ->and(inTenant($this->tenant, fn () => $this->haul->fresh())?->settlement_id)->toBeNull()
        ->and(AuditEntry::query()->where('event', 'settlement_cancelled')->exists())->toBeTrue();

    $replacement = workflowSettlement();
    expect($replacement->number)->toBe(2)
        ->and(inTenant($this->tenant, fn () => $this->haul->fresh())?->settlement_id)->toBe($replacement->id);
});

it('niega los pasos del flujo al gerente y a cortes de otro cliente', function (): void {
    $settlement = workflowSettlement();
    $manager = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::OperationsManager)->create();

    $this->actingAs($manager)->post("/cortes/{$settlement->id}/revisar")->assertForbidden();
    $this->actingAs($manager)->get("/cortes/{$settlement->id}")->assertOk()->assertDontSee('Marcar como revisado');

    $other = User::factory()->withRole(DefaultRole::Finance)->create();
    $this->actingAs($other)->post("/cortes/{$settlement->id}/revisar")->assertNotFound();
    $this->actingAs($other)->post("/cortes/{$settlement->id}/pagar")->assertNotFound();

    expect(workflowReload($settlement)->status)->toBe(SettlementStatus::Draft);
});
