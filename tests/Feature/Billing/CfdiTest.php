<?php

declare(strict_types=1);

use App\Domain\Billing\Enums\CfdiStatus;
use App\Domain\Billing\Models\CfdiInvoice;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Tenants\Enums\TenantStatus;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/*
| CFDI automático por cada pago (COM-05). Facturama se simula con Http::fake;
| las credenciales son valores de prueba, no reales.
*/

const CFDI_WEBHOOK_SECRET = 'whsec_cfdi_solo_para_pruebas';

beforeEach(function (): void {
    config([
        'cashier.webhook.secret' => CFDI_WEBHOOK_SECRET,
        'services.facturama.base_url' => 'https://apisandbox.facturama.mx',
        'services.facturama.user' => 'usuario-prueba',
        'services.facturama.password' => 'clave-prueba',
        'services.facturama.expedition_place' => '45010',
        'services.facturama.serie' => 'VK',
    ]);

    $this->tenant = Tenant::factory()->create([
        'status' => TenantStatus::Active,
        'stripe_id' => 'cus_cfdi_1',
        'legal_name' => 'CONSTRUCTORA EJEMPLO',
        'rfc' => 'CEJ010101AB1',
    ]);
    $this->tenant->forceFill(['fiscal_regime' => '601', 'tax_zip_code' => '44100', 'cfdi_use' => 'G03', 'billing_email' => 'facturas@ejemplo.mx'])->save();

    $this->facturamaFails = false;
    Http::fake(function (Request $request) {
        if (str_contains($request->url(), '/3/cfdis')) {
            return test()->facturamaFails
                ? Http::response(['Message' => 'La solicitud no es válida.', 'ModelState' => ['Receiver.TaxZipCode' => ['El código postal no corresponde al RFC.']]], 400)
                : Http::response(['Id' => 'fact_'.Str::random(6), 'Serie' => 'VK', 'Folio' => '15', 'Complement' => ['TaxStamp' => ['Uuid' => '51990f08-5e34-4f5f-a188-bd7e23cd220a']]]);
        }

        if (str_contains($request->url(), '/cfdi/pdf/issued/')) {
            return Http::response(['ContentEncoding' => 'base64', 'Content' => base64_encode('%PDF-prueba')]);
        }

        return Http::response([], 200);
    });
});

function cfdiAdmin(Tenant $tenant): User
{
    return User::factory()->forTenant($tenant)->withRole(DefaultRole::Admin)->create([
        'two_factor_secret' => encrypt('SECRETO'),
        'two_factor_recovery_codes' => encrypt(json_encode(['codigo-1'])),
        'two_factor_confirmed_at' => now(),
    ]);
}

/**
 * Aviso invoice.payment_succeeded firmado como lo firma Stripe.
 */
function paidInvoiceEvent(string $invoiceId, int $amountCents = 149900, string $customer = 'cus_cfdi_1'): TestResponse
{
    $body = (string) json_encode(['id' => 'evt_'.Str::random(8), 'type' => 'invoice.payment_succeeded', 'data' => ['object' => [
        'id' => $invoiceId,
        'object' => 'invoice',
        'customer' => $customer,
        'amount_paid' => $amountCents,
        'currency' => 'mxn',
        'status' => 'paid',
        'billing_reason' => 'subscription_cycle',
        'metadata' => [],
        'status_transitions' => ['paid_at' => 1_796_000_000],
        'lines' => ['data' => [['description' => '1 × Plan Básico']]],
    ]]]);
    $timestamp = time();
    $signature = hash_hmac('sha256', $timestamp.'.'.$body, CFDI_WEBHOOK_SECRET);

    return test()->call('POST', '/api/stripe/webhook', [], [], [], [
        'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
    ], $body);
}

function cfdiFor(Tenant $tenant, string $stripeInvoiceId): CfdiInvoice
{
    return inTenant($tenant, fn () => CfdiInvoice::query()->where('stripe_invoice_id', $stripeInvoiceId)->firstOrFail());
}

it('timbra un CFDI con IVA desglosado cuando Stripe confirma el pago, una sola vez', function (): void {
    paidInvoiceEvent('in_pago_1')->assertOk();
    paidInvoiceEvent('in_pago_1')->assertOk();

    $cfdi = cfdiFor($this->tenant, 'in_pago_1');
    expect($cfdi->status)->toBe(CfdiStatus::Issued)
        ->and($cfdi->uuid)->toBe('51990f08-5e34-4f5f-a188-bd7e23cd220a')
        ->and($cfdi->total)->toBe('1499.00')
        ->and($cfdi->receiver['Rfc'] ?? null)->toBe('CEJ010101AB1');

    Http::assertSentCount(2); // Un timbrado y un envío por correo.
    Http::assertSent(function (Request $request): bool {
        if (! str_contains($request->url(), '/3/cfdis')) {
            return false;
        }

        $item = $request['Items'][0];

        return $request['Receiver']['FiscalRegime'] === '601'
            && $request['Receiver']['TaxZipCode'] === '44100'
            && $request['ExpeditionPlace'] === '45010'
            && $request['PaymentMethod'] === 'PUE'
            && abs($item['Subtotal'] - 1292.24) < 0.001
            && abs($item['Taxes'][0]['Total'] - 206.76) < 0.001
            && abs($item['Total'] - 1499.00) < 0.001
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('usuario-prueba:clave-prueba'));
    });
    Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'Email=facturas%40ejemplo.mx'));
});

it('espera los datos fiscales y timbra al guardarlos', function (): void {
    $this->tenant->forceFill(['fiscal_regime' => null])->save();

    paidInvoiceEvent('in_sin_datos')->assertOk();
    expect(cfdiFor($this->tenant, 'in_sin_datos')->status)->toBe(CfdiStatus::Pending);
    Http::assertNothingSent();

    $admin = cfdiAdmin($this->tenant);
    $this->actingAs($admin)->get('/facturacion')->assertOk()->assertSee('Captura tus datos fiscales');

    $this->actingAs($admin)->put('/facturacion/datos-fiscales', [
        'legal_name' => 'constructora ejemplo',
        'rfc' => 'cej010101ab1',
        'fiscal_regime' => '601',
        'tax_zip_code' => '44100',
        'cfdi_use' => 'G03',
        'billing_email' => '',
    ])->assertRedirect('/facturacion')->assertSessionHasNoErrors();

    $tenant = Tenant::query()->findOrFail($this->tenant->id);
    expect($tenant->legal_name)->toBe('CONSTRUCTORA EJEMPLO')
        ->and($tenant->billing_email)->toBeNull()
        ->and(cfdiFor($tenant, 'in_sin_datos')->status)->toBe(CfdiStatus::Issued);
});

it('valida los datos fiscales y solo el administrador los cambia', function (): void {
    $admin = cfdiAdmin($this->tenant);

    $this->actingAs($admin)->put('/facturacion/datos-fiscales', [
        'legal_name' => 'X', 'rfc' => 'NO-ES-RFC', 'fiscal_regime' => '999', 'tax_zip_code' => '123', 'cfdi_use' => 'P01',
    ])->assertSessionHasErrors(['rfc', 'fiscal_regime', 'tax_zip_code', 'cfdi_use']);

    $finance = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Finance)->create();
    $this->actingAs($finance)->put('/facturacion/datos-fiscales', [
        'legal_name' => 'OTRA', 'rfc' => 'CEJ010101AB1', 'fiscal_regime' => '601', 'tax_zip_code' => '44100', 'cfdi_use' => 'G03',
    ])->assertForbidden();
});

it('guarda el motivo del rechazo y permite reintentar', function (): void {
    $this->facturamaFails = true;
    paidInvoiceEvent('in_rechazo')->assertOk();

    $cfdi = cfdiFor($this->tenant, 'in_rechazo');
    expect($cfdi->status)->toBe(CfdiStatus::Failed)
        ->and($cfdi->error)->toContain('El código postal no corresponde al RFC.');

    $this->facturamaFails = false;
    $admin = cfdiAdmin($this->tenant);
    $this->actingAs($admin)->post("/facturacion/cfdi/{$cfdi->id}/reintentar")->assertRedirect('/facturacion')->assertSessionHas('status');

    $cfdi = cfdiFor($this->tenant, 'in_rechazo');
    expect($cfdi->status)->toBe(CfdiStatus::Issued)->and($cfdi->attempts)->toBe(2);

    // Ya timbrado no se vuelve a timbrar.
    $this->actingAs($admin)->post("/facturacion/cfdi/{$cfdi->id}/reintentar")->assertStatus(409);
});

it('deja pendiente el CFDI si Facturama no está configurado', function (): void {
    config(['services.facturama.password' => null]);

    paidInvoiceEvent('in_sin_facturama')->assertOk();

    expect(cfdiFor($this->tenant, 'in_sin_facturama')->status)->toBe(CfdiStatus::Pending);
    Http::assertNothingSent();
});

it('descarga el PDF solo a quien ve la facturación del mismo cliente', function (): void {
    paidInvoiceEvent('in_descarga')->assertOk();
    $cfdi = cfdiFor($this->tenant, 'in_descarga');

    $finance = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Finance)->create();
    $this->actingAs($finance)->get("/facturacion/cfdi/{$cfdi->id}/pdf")
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $resident = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Resident)->create();
    $this->actingAs($resident)->get("/facturacion/cfdi/{$cfdi->id}/pdf")->assertForbidden();

    $other = Tenant::factory()->create();
    $this->actingAs(cfdiAdmin($other))->get("/facturacion/cfdi/{$cfdi->id}/pdf")->assertNotFound();
});

it('no registra pagos en cero ni de clientes desconocidos', function (): void {
    paidInvoiceEvent('in_cero', 0)->assertOk();
    paidInvoiceEvent('in_ajeno', 1000, 'cus_desconocido')->assertOk();

    expect(inTenant($this->tenant, fn () => CfdiInvoice::query()->count()))->toBe(0);
});
