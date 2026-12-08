<?php

declare(strict_types=1);

namespace App\Domain\Billing\Jobs;

use App\Domain\Billing\Actions\IssueCfdi;
use App\Domain\Billing\Models\CfdiInvoice;
use App\Domain\Tenants\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Timbra un CFDI fuera de la petición (COM-05): el webhook de Stripe responde
 * de inmediato y Facturama puede tardar.
 */
final class IssueCfdiJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $tenantId,
        public readonly int $invoiceId,
    ) {
        $this->afterCommit();
    }

    public function handle(IssueCfdi $issue, TenantContext $context): void
    {
        $tenant = Tenant::query()->find($this->tenantId);

        if ($tenant === null) {
            return;
        }

        $context->run($tenant, function () use ($issue, $tenant): void {
            $invoice = CfdiInvoice::query()->find($this->invoiceId);

            if ($invoice !== null) {
                $issue->handle($tenant, $invoice);
            }
        });
    }
}
