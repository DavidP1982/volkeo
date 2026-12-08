<?php

declare(strict_types=1);

use App\Domain\Billing\Enums\CreditEntryType;
use App\Domain\Billing\Models\CreditLedgerEntry;
use App\Domain\Billing\Models\CreditPack;
use App\Domain\Billing\Models\Plan;
use App\Domain\Billing\Support\BillingStatus;
use App\Domain\Capture\Models\Device;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Catalogs\Support\TruckQrCode;
use App\Domain\Hauls\Actions\RejectHaul;
use App\Domain\Hauls\Actions\ValidateHaul;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Tenants\Enums\TenantStatus;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/*
| Cobro con Stripe (COM-03): plan con acarreos incluidos, créditos para lo
| que exceda, webhook firmado y límite negativo de la captura.
| No se llama a Stripe: los avisos se simulan con la firma de prueba.
*/

const BILLING_WEBHOOK_SECRET = 'whsec_solo_para_pruebas';

beforeEach(function (): void {
    Storage::fake('local');
    config(['cashier.webhook.secret' => BILLING_WEBHOOK_SECRET, 'cashier.secret' => null, 'volkeo.credits.overdraft' => 100]);

    $this->tenant = Tenant::factory()->create(['status' => TenantStatus::Active, 'stripe_id' => 'cus_prueba_1']);
    $this->finance = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Finance)->create();

    [$this->site, $this->device, $this->truck, $this->material] = inTenant($this->tenant, function (): array {
        $site = Site::factory()->create();

        return [
            $site,
            Device::factory()->active('k1')->create(['site_id' => $site->id]),
            Truck::factory()->create(),
            Material::factory()->create(),
        ];
    });

    $this->plan = Plan::query()->create([
        'name' => 'Básico', 'stripe_price_id' => 'price_plan_basico', 'interval' => 'month',
        'price' => '1499.00', 'currency' => 'mxn', 'hauls_included' => 2, 'is_active' => true,
    ]);
    $this->pack = CreditPack::query()->create([
        'name' => 'Paquete 1,000', 'stripe_price_id' => 'price_paquete_mil', 'credits' => 1000,
        'price' => '500.00', 'currency' => 'mxn', 'is_active' => true,
    ]);
});

function billingAdmin(Tenant $tenant): User
{
    return User::factory()->forTenant($tenant)->withRole(DefaultRole::Admin)->create([
        'two_factor_secret' => encrypt('SECRETO'),
        'two_factor_recovery_codes' => encrypt(json_encode(['codigo-1'])),
        'two_factor_confirmed_at' => now(),
    ]);
}

function billingCapture(): TestResponse
{
    return deviceCall(test()->device, 'k1', 'POST', '/api/device/v1/hauls', ['hauls' => [[
        'client_uuid' => (string) Str::uuid(),
        'occurred_at' => now()->subMinutes(5)->toIso8601String(),
        'qr' => app(TruckQrCode::class)->payload(test()->truck),
        'material_id' => test()->material->id,
        'fill_percentage' => 100,
        'direction' => 'exit',
    ]]]);
}

/**
 * Envía un aviso de Stripe firmado como lo firma Stripe: HMAC-SHA256 de "t.cuerpo".
 *
 * @param  array<string, mixed>  $object
 */
function stripeEvent(string $type, array $object, ?string $secret = BILLING_WEBHOOK_SECRET): TestResponse
{
    $body = (string) json_encode(['id' => 'evt_'.Str::random(10), 'type' => $type, 'data' => ['object' => $object]]);
    $timestamp = time();
    $signature = hash_hmac('sha256', $timestamp.'.'.$body, (string) $secret);

    return test()->call('POST', '/api/stripe/webhook', [], [], [], [
        'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
    ], $body);
}

/**
 * @return array<string, mixed>
 */
function creditSession(string $id, array $overrides = []): array
{
    return array_replace([
        'id' => $id,
        'object' => 'checkout.session',
        'mode' => 'payment',
        'customer' => 'cus_prueba_1',
        'payment_status' => 'paid',
        'amount_total' => 50000,
        'currency' => 'mxn',
        'metadata' => [
            'volkeo_purpose' => 'credits',
            'tenant_id' => (string) test()->tenant->id,
            'credit_pack_id' => (string) test()->pack->id,
        ],
    ], $overrides);
}

function subscribeTenant(Tenant $tenant, string $price = 'price_plan_basico'): void
{
    $tenant->subscriptions()->create([
        'type' => 'default',
        'stripe_id' => 'sub_'.Str::random(10),
        'stripe_status' => 'active',
        'stripe_price' => $price,
        'quantity' => 1,
    ]);
}

function freshTenant(): Tenant
{
    return Tenant::query()->findOrFail(test()->tenant->id);
}

it('muestra plan y créditos al administrador y a finanzas, y a nadie más', function (): void {
    $admin = billingAdmin($this->tenant);

    $this->actingAs($admin)->get('/facturacion')->assertOk()
        ->assertSee('Plan y créditos')->assertSee('Básico')->assertSee('Contratar')->assertSee('Comprar');

    // Finanzas ve, pero no paga.
    $this->actingAs($this->finance)->get('/facturacion')->assertOk()->assertDontSee('Contratar');
    $this->actingAs($this->finance)->post("/facturacion/creditos/{$this->pack->id}")->assertForbidden();

    $resident = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Resident)->create();
    $this->actingAs($resident)->get('/facturacion')->assertForbidden();
    $this->actingAs($resident)->post("/facturacion/planes/{$this->plan->id}")->assertForbidden();
});

it('no muestra los movimientos de otro cliente', function (): void {
    app(App\Domain\Billing\Support\CreditLedger::class)->apply($this->tenant, CreditEntryType::Adjustment, 77, null, ['note' => 'Ajuste del cliente A']);

    $other = Tenant::factory()->create();
    $otherAdmin = billingAdmin($other);

    $this->actingAs($otherAdmin)->get('/facturacion')->assertOk()->assertDontSee('Ajuste del cliente A');
    expect(inTenant($other, fn () => CreditLedgerEntry::query()->count()))->toBe(0);
});

it('avisa si el cobro en línea no está configurado', function (): void {
    $admin = billingAdmin($this->tenant);

    $this->actingAs($admin)->post("/facturacion/planes/{$this->plan->id}")
        ->assertRedirect('/facturacion')
        ->assertSessionHasErrors('billing');
});

it('rechaza avisos sin firma válida o sin secreto configurado', function (): void {
    stripeEvent('checkout.session.completed', creditSession('cs_sin_firma'), 'whsec_otro')->assertForbidden();

    config(['cashier.webhook.secret' => null]);
    stripeEvent('checkout.session.completed', creditSession('cs_sin_secreto'))->assertForbidden();

    expect(freshTenant()->credit_balance)->toBe(0);
});

it('suma los créditos cuando Stripe confirma el pago, una sola vez', function (): void {
    $this->tenant->update(['status' => TenantStatus::Trial, 'trial_ends_at' => now()->addDays(3)]);

    stripeEvent('checkout.session.completed', creditSession('cs_pago_1'))->assertOk();
    stripeEvent('checkout.session.completed', creditSession('cs_pago_1'))->assertOk();

    $tenant = freshTenant();
    expect($tenant->credit_balance)->toBe(1000)
        ->and($tenant->status)->toBe(TenantStatus::Active)
        ->and(inTenant($tenant, fn () => CreditLedgerEntry::query()->where('type', CreditEntryType::Purchase->value)->count()))->toBe(1);
});

it('no suma créditos si el importe o el cliente no coinciden', function (): void {
    stripeEvent('checkout.session.completed', creditSession('cs_importe', ['amount_total' => 100]))->assertOk();
    stripeEvent('checkout.session.completed', creditSession('cs_cliente', ['customer' => 'cus_de_otro']))->assertOk();

    $other = Tenant::factory()->create(['stripe_id' => 'cus_de_otro']);
    stripeEvent('checkout.session.completed', creditSession('cs_metadatos', ['customer' => 'cus_de_otro']))->assertOk();

    expect(freshTenant()->credit_balance)->toBe(0)
        ->and(Tenant::query()->findOrFail($other->id)->credit_balance)->toBe(0);
});

it('suma los créditos de un pago diferido (OXXO) hasta que se confirma', function (): void {
    stripeEvent('checkout.session.completed', creditSession('cs_oxxo', ['payment_status' => 'unpaid']))->assertOk();
    expect(freshTenant()->credit_balance)->toBe(0);

    stripeEvent('checkout.session.async_payment_succeeded', creditSession('cs_oxxo'))->assertOk();
    expect(freshTenant()->credit_balance)->toBe(1000);
});

it('activa el plan y termina la prueba cuando Stripe crea la suscripción', function (): void {
    $this->tenant->update(['status' => TenantStatus::Trial, 'trial_ends_at' => now()->addDays(3)]);

    stripeEvent('customer.subscription.created', [
        'id' => 'sub_prueba_1',
        'object' => 'subscription',
        'customer' => 'cus_prueba_1',
        'status' => 'active',
        'metadata' => [],
        'items' => ['data' => [[
            'id' => 'si_prueba_1',
            'quantity' => 1,
            'price' => ['id' => 'price_plan_basico', 'product' => 'prod_basico'],
        ]]],
    ])->assertOk();

    $tenant = freshTenant();
    $status = BillingStatus::for($tenant);

    expect($tenant->status)->toBe(TenantStatus::Active)
        ->and($tenant->subscribed('default'))->toBeTrue()
        ->and($status->plan?->id)->toBe($this->plan->id)
        ->and($status->haulsIncluded())->toBe(2);
});

it('cobra un crédito solo por los acarreos que exceden el plan y lo devuelve al rechazar', function (): void {
    subscribeTenant($this->tenant);

    billingCapture()->assertOk()->assertJsonPath('results.0.status', 'created');
    billingCapture()->assertOk();
    expect(freshTenant()->credit_balance)->toBe(0);

    billingCapture()->assertOk();
    expect(freshTenant()->credit_balance)->toBe(-1);

    $third = inTenant($this->tenant, fn () => Haul::query()->latest('id')->firstOrFail());

    inTenant($this->tenant, fn () => app(RejectHaul::class)->handle($this->finance, $third, 'Viaje duplicado'));
    expect(freshTenant()->credit_balance)->toBe(0);

    // Si se vuelve a validar, se vuelve a cobrar.
    inTenant($this->tenant, fn () => app(ValidateHaul::class)->handle($this->finance, $third));
    expect(freshTenant()->credit_balance)->toBe(-1);

    // Un acarreo dentro del plan no tiene crédito que devolver.
    $first = inTenant($this->tenant, fn () => Haul::query()->oldest('id')->firstOrFail());
    inTenant($this->tenant, fn () => app(RejectHaul::class)->handle($this->finance, $first, 'Error de captura'));
    expect(freshTenant()->credit_balance)->toBe(-1);
});

it('no cobra créditos durante la prueba gratuita', function (): void {
    $this->tenant->update(['status' => TenantStatus::Trial, 'trial_ends_at' => now()->addDays(3)]);

    billingCapture()->assertOk()->assertJsonPath('results.0.status', 'created');

    expect(freshTenant()->credit_balance)->toBe(0)
        ->and(inTenant($this->tenant, fn () => CreditLedgerEntry::query()->count()))->toBe(0);
});

it('captura en negativo hasta el límite y después responde 402', function (): void {
    config(['volkeo.credits.overdraft' => 1]);

    billingCapture()->assertOk()->assertJsonPath('results.0.status', 'created');
    expect(freshTenant()->credit_balance)->toBe(-1);

    billingCapture()->assertStatus(402)
        ->assertJsonPath('message', fn (string $message): bool => str_contains($message, 'Se acabaron los créditos'));

    // Usuario recién leído, como en una petición real: el saldo lo cambió la captura.
    $finance = User::query()->findOrFail($this->finance->id);
    $this->actingAs($finance)->get('/panel')->assertSee('Se acabaron los créditos');
    $this->actingAs($this->finance)->get('/acarreos')->assertOk();

    // Al comprar créditos la captura sigue.
    stripeEvent('checkout.session.completed', creditSession('cs_recarga'))->assertOk();
    billingCapture()->assertOk();
    expect(freshTenant()->credit_balance)->toBe(998);
});

it('ajusta créditos a mano solo con motivo', function (): void {
    $this->artisan('volkeo:ajustar-creditos', ['cliente' => $this->tenant->id, 'cantidad' => 50])->assertFailed();
    $this->artisan('volkeo:ajustar-creditos', ['cliente' => $this->tenant->id, 'cantidad' => 50, '--motivo' => 'Pago por transferencia'])->assertSuccessful();

    expect(freshTenant()->credit_balance)->toBe(50);
});

it('da de alta planes y paquetes ligados a un precio de Stripe', function (): void {
    $this->artisan('volkeo:catalogo-cobro', ['tipo' => 'plan', 'stripe_price_id' => 'price_pro', 'nombre' => 'Pro', 'precio' => '2999.00', 'cantidad' => 1500])
        ->assertSuccessful();
    $this->artisan('volkeo:catalogo-cobro', ['tipo' => 'paquete', 'stripe_price_id' => 'no_es_precio', 'nombre' => 'Malo', 'precio' => '10', 'cantidad' => 5])
        ->assertFailed();

    expect(Plan::query()->where('stripe_price_id', 'price_pro')->value('hauls_included'))->toBe(1500)
        ->and(CreditPack::query()->where('name', 'Malo')->exists())->toBeFalse();
});

it('abre el portal de Stripe solo al administrador y después del primer pago', function (): void {
    $admin = billingAdmin($this->tenant);

    // El cliente ya pagó (tiene cliente en Stripe): el administrador ve el botón; finanzas no.
    $this->actingAs($admin)->get('/facturacion')->assertSee('Tarjeta, pagos y facturas');
    $this->actingAs($this->finance)->get('/facturacion')->assertDontSee('Tarjeta, pagos y facturas');
    $this->actingAs($this->finance)->post('/facturacion/portal')->assertForbidden();

    // Sin llave de Stripe, avisa en lugar de fallar.
    $this->actingAs($admin)->post('/facturacion/portal')->assertRedirect('/facturacion')->assertSessionHasErrors('billing');

    // Sin pagos previos no hay portal.
    config(['cashier.secret' => 'sk_test_valor_de_prueba']);
    $other = Tenant::factory()->create();
    $otherAdmin = billingAdmin($other);

    $this->actingAs($otherAdmin)->get('/facturacion')->assertDontSee('Tarjeta, pagos y facturas');
    $this->actingAs($otherAdmin)->post('/facturacion/portal')
        ->assertRedirect('/facturacion')
        ->assertSessionHasErrors(['billing' => 'Aún no hay pagos registrados. El portal se habilita después de tu primer pago.']);
});
