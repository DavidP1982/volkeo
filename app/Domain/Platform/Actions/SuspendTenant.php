<?php

declare(strict_types=1);

namespace App\Domain\Platform\Actions;

use App\Domain\Tenants\Enums\TenantStatus;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use DomainException;

/**
 * Suspende a un cliente (MAS-01). Conserva todos sus datos y sus usuarios
 * pueden consultar, pero sus dispositivos ya no registran acarreos. Guarda el
 * estatus previo para regresar a él al reactivar.
 */
final readonly class SuspendTenant
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @throws DomainException Si ya está suspendido.
     */
    public function handle(User $actor, Tenant $tenant, string $reason): void
    {
        if ($tenant->status === TenantStatus::Suspended) {
            throw new DomainException('El cliente ya está suspendido.');
        }

        $previous = $tenant->status;

        $tenant->forceFill([
            'status' => TenantStatus::Suspended,
            'suspended_at' => now(),
            'suspension_reason' => $reason,
            'status_before_suspension' => $previous->value,
        ])->save();

        $this->audit->record(
            event: 'tenant_suspended',
            description: "Cliente suspendido por plataforma: {$reason}",
            causer: $actor,
            subject: $tenant,
            properties: ['reason' => $reason, 'previous_status' => $previous->value],
            tenantId: $tenant->id,
            log: AuditLogger::BILLING,
        );
    }
}
