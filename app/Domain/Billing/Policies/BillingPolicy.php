<?php

declare(strict_types=1);

namespace App\Domain\Billing\Policies;

use App\Domain\Identity\Authorization\Permission;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;

/**
 * Quién ve y paga el plan de un cliente (COM-03).
 *
 * Ver: billing.view (finanzas) o billing.manage. Contratar y comprar
 * créditos: billing.manage (administrador). Siempre de su propio cliente.
 */
final class BillingPolicy
{
    public function viewBilling(User $user, Tenant $tenant): bool
    {
        return $user->tenant_id === $tenant->id
            && ($user->can(Permission::BillingView->value) || $user->can(Permission::BillingManage->value));
    }

    public function manageBilling(User $user, Tenant $tenant): bool
    {
        return $user->tenant_id === $tenant->id && $user->can(Permission::BillingManage->value);
    }
}
