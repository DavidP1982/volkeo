<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Enums\CfdiStatus;
use App\Domain\Billing\Jobs\IssueCfdiJob;
use App\Domain\Billing\Models\CfdiInvoice;
use App\Domain\Tenants\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Laravel\Cashier\Cashier;

/**
 * Registra un pago confirmado por Stripe para facturarlo (COM-05).
 *
 * Se llama desde el webhook firmado con `invoice.payment_succeeded`: cubre los
 * cobros del plan y las compras de créditos (que generan factura de Stripe
 * desde COM-04). Una factura de Stripe da un solo CFDI aunque el aviso llegue
 * varias veces.
 */
final readonly class RecordPaidInvoice
{
    public function __construct(private TenantContext $context) {}

    /**
     * @param  array<string, mixed>  $stripeInvoice  Objeto invoice tal como lo manda Stripe.
     */
    public function handle(array $stripeInvoice): ?CfdiInvoice
    {
        $id = $stripeInvoice['id'] ?? null;
        $customer = $stripeInvoice['customer'] ?? null;
        $amount = (int) ($stripeInvoice['amount_paid'] ?? 0);

        if (! is_string($id) || ! is_string($customer) || $amount <= 0) {
            return null;
        }

        $tenant = Cashier::findBillable($customer);

        if (! $tenant instanceof Tenant) {
            return null;
        }

        return $this->context->run($tenant, function () use ($tenant, $stripeInvoice, $id, $amount): CfdiInvoice {
            $invoice = CfdiInvoice::query()->firstOrCreate(['stripe_invoice_id' => $id], [
                'concept' => $this->concept($stripeInvoice),
                'total' => number_format($amount / 100, 2, '.', ''),
                'currency' => strtolower(is_string($stripeInvoice['currency'] ?? null) ? $stripeInvoice['currency'] : 'mxn'),
                'status' => CfdiStatus::Pending,
                'paid_at' => $this->paidAt($stripeInvoice),
            ]);

            if ($invoice->wasRecentlyCreated) {
                IssueCfdiJob::dispatch($tenant->id, $invoice->id);
            }

            return $invoice;
        });
    }

    /**
     * Concepto del CFDI: compra de créditos o plan, con la descripción de Stripe.
     *
     * @param  array<string, mixed>  $stripeInvoice
     */
    private function concept(array $stripeInvoice): string
    {
        $metadata = is_array($stripeInvoice['metadata'] ?? null) ? $stripeInvoice['metadata'] : [];
        $lines = is_array($stripeInvoice['lines'] ?? null) && is_array($stripeInvoice['lines']['data'] ?? null) ? $stripeInvoice['lines']['data'] : [];
        $first = is_array($lines[0] ?? null) ? $lines[0] : [];
        $detail = is_string($first['description'] ?? null) ? trim($first['description']) : '';

        $base = ($metadata['volkeo_purpose'] ?? null) === 'credits'
            ? 'Créditos de acarreo Volkeo'
            : 'Suscripción a Volkeo, plataforma de control de acarreos';

        return mb_substr($detail === '' ? $base : $base.': '.$detail, 0, 255);
    }

    /**
     * @param  array<string, mixed>  $stripeInvoice
     */
    private function paidAt(array $stripeInvoice): CarbonImmutable
    {
        $transitions = is_array($stripeInvoice['status_transitions'] ?? null) ? $stripeInvoice['status_transitions'] : [];
        $paidAt = $transitions['paid_at'] ?? null;

        return is_int($paidAt) ? CarbonImmutable::createFromTimestamp($paidAt) : CarbonImmutable::now();
    }
}
