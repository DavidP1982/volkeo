<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Enums\CfdiStatus;
use App\Domain\Billing\Exceptions\FacturamaException;
use App\Domain\Billing\Models\CfdiInvoice;
use App\Domain\Billing\Support\FacturamaClient;
use App\Domain\Tenants\Models\Tenant;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\Log;

/**
 * Timbra en Facturama el CFDI de un pago (COM-05).
 *
 * Ingreso (I), pago en una exhibición (PUE), un concepto con IVA trasladado
 * del 16% desglosado del importe cobrado (los precios de Volkeo incluyen IVA).
 * Si faltan datos fiscales o Facturama no está configurado, el CFDI queda
 * por timbrar; si Facturama lo rechaza, queda con el motivo para reintentar.
 * Nunca lanza: el pago ya está hecho y el timbrado se puede repetir.
 */
final readonly class IssueCfdi
{
    private const string IVA_RATE = '0.16';

    public function __construct(
        private FacturamaClient $facturama,
        private AuditLogger $audit,
    ) {}

    public function handle(Tenant $tenant, CfdiInvoice $invoice): CfdiInvoice
    {
        if ($invoice->status === CfdiStatus::Issued) {
            return $invoice;
        }

        if (! $this->facturama->isConfigured()) {
            return $this->pending($invoice, 'La facturación electrónica aún no está configurada.');
        }

        if (! $tenant->hasFiscalData()) {
            return $this->pending($invoice, 'Faltan los datos fiscales del cliente.');
        }

        if (strtolower($invoice->currency) !== 'mxn') {
            return $this->fail($invoice, 'Solo se timbran pagos en pesos mexicanos.');
        }

        $receiver = [
            'Rfc' => mb_strtoupper(trim((string) $tenant->rfc)),
            'Name' => mb_strtoupper(trim((string) $tenant->legal_name)),
            'CfdiUse' => (string) $tenant->cfdi_use,
            'FiscalRegime' => (string) $tenant->fiscal_regime,
            'TaxZipCode' => (string) $tenant->tax_zip_code,
        ];

        $invoice->attempts++;

        try {
            $cfdi = $this->facturama->createCfdi($this->payload($invoice, $receiver));
        } catch (FacturamaException $exception) {
            return $this->fail($invoice, $exception->getMessage());
        }

        $stamp = is_array($cfdi['Complement'] ?? null) && is_array($cfdi['Complement']['TaxStamp'] ?? null) ? $cfdi['Complement']['TaxStamp'] : [];

        $invoice->forceFill([
            'status' => CfdiStatus::Issued,
            'facturama_id' => is_scalar($cfdi['Id'] ?? null) ? (string) $cfdi['Id'] : null,
            'uuid' => is_string($stamp['Uuid'] ?? null) ? $stamp['Uuid'] : null,
            'serie' => is_scalar($cfdi['Serie'] ?? null) ? (string) $cfdi['Serie'] : null,
            'folio' => is_scalar($cfdi['Folio'] ?? null) ? (string) $cfdi['Folio'] : null,
            'receiver' => $receiver,
            'error' => null,
            'issued_at' => now(),
        ])->save();

        $this->audit->record(
            event: 'cfdi_issued',
            description: "CFDI {$invoice->uuid} timbrado por \${$invoice->total}.",
            subject: $invoice,
            properties: ['uuid' => $invoice->uuid, 'stripe_invoice' => $invoice->stripe_invoice_id],
            tenantId: $tenant->id,
            log: AuditLogger::BILLING,
        );

        $this->email($tenant, $invoice);

        return $invoice;
    }

    /**
     * Cuerpo de POST /3/cfdis.
     *
     * @param  array<string, string>  $receiver
     * @return array<string, mixed>
     */
    private function payload(CfdiInvoice $invoice, array $receiver): array
    {
        $totalCents = (int) round(((float) $invoice->total) * 100);
        $subtotalCents = (int) round($totalCents / (1 + (float) self::IVA_RATE));
        $ivaCents = $totalCents - $subtotalCents;

        $subtotal = $subtotalCents / 100;
        $iva = $ivaCents / 100;
        $total = $totalCents / 100;

        return [
            'NameId' => '1',
            'Serie' => (string) config('services.facturama.serie'),
            'Folio' => (string) $invoice->id,
            'CfdiType' => 'I',
            'Currency' => 'MXN',
            'ExpeditionPlace' => (string) config('services.facturama.expedition_place'),
            'PaymentForm' => (string) config('services.facturama.payment_form'),
            'PaymentMethod' => 'PUE',
            'Receiver' => $receiver,
            'Items' => [[
                'ProductCode' => (string) config('services.facturama.product_code'),
                'IdentificationNumber' => 'VK-'.$invoice->id,
                'Description' => $invoice->concept,
                'Unit' => 'Servicio',
                'UnitCode' => (string) config('services.facturama.unit_code'),
                'UnitPrice' => $subtotal,
                'Quantity' => 1,
                'Subtotal' => $subtotal,
                'TaxObject' => '02',
                'Taxes' => [[
                    'Total' => $iva,
                    'Name' => 'IVA',
                    'Base' => $subtotal,
                    'Rate' => (float) self::IVA_RATE,
                    'IsRetention' => false,
                ]],
                'Total' => $total,
            ]],
        ];
    }

    private function email(Tenant $tenant, CfdiInvoice $invoice): void
    {
        if ($invoice->facturama_id === null || ! filled($tenant->billing_email)) {
            return;
        }

        try {
            $this->facturama->sendByEmail($invoice->facturama_id, (string) $tenant->billing_email);
        } catch (FacturamaException $exception) {
            // El CFDI ya está timbrado; el cliente lo puede descargar en Facturación.
            Log::warning('No se pudo enviar el CFDI por correo.', ['cfdi' => $invoice->id, 'error' => $exception->getMessage()]);
        }
    }

    private function pending(CfdiInvoice $invoice, string $reason): CfdiInvoice
    {
        $invoice->forceFill(['status' => CfdiStatus::Pending, 'error' => $reason])->save();

        return $invoice;
    }

    private function fail(CfdiInvoice $invoice, string $reason): CfdiInvoice
    {
        $invoice->forceFill(['status' => CfdiStatus::Failed, 'error' => mb_substr($reason, 0, 1000)])->save();

        Log::warning('Facturama no timbró un CFDI.', ['cfdi' => $invoice->id, 'error' => $reason]);

        return $invoice;
    }
}
