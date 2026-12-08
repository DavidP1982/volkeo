<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Enums\CfdiStatus;
use App\Domain\Billing\Jobs\IssueCfdiJob;
use App\Domain\Billing\Models\CfdiInvoice;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use App\Support\Audit\AuditLogger;

/**
 * Guarda los datos fiscales del cliente (COM-05) y timbra los pagos que
 * esperaban esos datos.
 */
final readonly class SaveFiscalData
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array{legal_name: string, rfc: string, fiscal_regime: string, tax_zip_code: string, cfdi_use: string, billing_email?: string|null}  $data
     */
    public function handle(User $actor, Tenant $tenant, array $data): void
    {
        $before = $tenant->only(['legal_name', 'rfc', 'fiscal_regime', 'tax_zip_code', 'cfdi_use', 'billing_email']);

        $tenant->forceFill([
            'legal_name' => $data['legal_name'],
            'rfc' => $data['rfc'],
            'fiscal_regime' => $data['fiscal_regime'],
            'tax_zip_code' => $data['tax_zip_code'],
            'cfdi_use' => $data['cfdi_use'],
            'billing_email' => ($data['billing_email'] ?? '') === '' ? null : $data['billing_email'],
        ])->save();

        $this->audit->record(
            event: 'fiscal_data_updated',
            description: 'Actualizó los datos fiscales para facturación.',
            causer: $actor,
            subject: $tenant,
            properties: ['before' => $before, 'after' => $tenant->only(array_keys($before))],
            log: AuditLogger::BILLING,
        );

        CfdiInvoice::query()
            ->where('status', CfdiStatus::Pending->value)
            ->pluck('id')
            ->each(fn ($id) => IssueCfdiJob::dispatch($tenant->id, (int) $id));
    }
}
