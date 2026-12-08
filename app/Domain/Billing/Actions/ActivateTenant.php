<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Tenants\Enums\TenantStatus;
use App\Domain\Tenants\Models\Tenant;
use App\Support\Audit\AuditLogger;

/**
 * Termina la prueba gratuita cuando el cliente paga (COM-03): al contratar un
 * plan o comprar créditos pasa de "prueba" a "activo". No reactiva a un
 * cliente suspendido; eso lo decide MASTER (MAS-01).
 */
final readonly class ActivateTenant
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(Tenant $tenant): void
    {
        if ($tenant->status !== TenantStatus::Trial) {
            return;
        }

        $tenant->forceFill(['status' => TenantStatus::Active])->save();

        $this->audit->record(
            event: 'trial_ended_paid',
            description: 'Terminó la prueba gratuita: el cliente contrató un plan o compró créditos.',
            subject: $tenant,
            tenantId: $tenant->id,
            log: AuditLogger::BILLING,
        );
    }
}
