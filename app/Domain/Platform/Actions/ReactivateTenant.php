<?php

declare(strict_types=1);

namespace App\Domain\Platform\Actions;

use App\Domain\Tenants\Enums\TenantStatus;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use DomainException;

/**
 * Reactiva a un cliente suspendido (MAS-01): regresa al estatus que tenía
 * (prueba gratuita o activo), así una prueba no se convierte en plan.
 */
final readonly class ReactivateTenant
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @throws DomainException Si no está suspendido.
     */
    public function handle(User $actor, Tenant $tenant, string $reason): void
    {
        if ($tenant->status !== TenantStatus::Suspended) {
            throw new DomainException('El cliente no está suspendido.');
        }

        $status = TenantStatus::tryFrom((string) $tenant->status_before_suspension);
        $status = $status === null || $status === TenantStatus::Suspended ? TenantStatus::Active : $status;

        $tenant->forceFill([
            'status' => $status,
            'suspended_at' => null,
            'suspension_reason' => null,
            'status_before_suspension' => null,
        ])->save();

        $this->audit->record(
            event: 'tenant_reactivated',
            description: "Cliente reactivado por plataforma: {$reason}",
            causer: $actor,
            subject: $tenant,
            properties: ['reason' => $reason, 'status' => $status->value],
            tenantId: $tenant->id,
            log: AuditLogger::BILLING,
        );
    }
}
