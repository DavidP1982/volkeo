<?php

declare(strict_types=1);

namespace App\Domain\Platform\Support;

use App\Domain\Billing\Models\Plan;
use App\Domain\Hauls\Enums\HaulStatus;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Tenants\Enums\TenantStatus;
use App\Domain\Tenants\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Listado de clientes para MASTER y soporte (MAS-01): plan, consumo del mes,
 * saldo y estatus.
 *
 * Es el único lugar fuera del cliente que cuenta acarreos de todos: solo el
 * número por cliente, nunca los acarreos mismos (regla 1 de CLAUDE.md: los
 * global scopes solo se quitan en app/Domain/Platform).
 */
final class TenantDirectory
{
    /**
     * @return LengthAwarePaginator<int, Tenant>
     */
    public function paginate(?string $search, ?TenantStatus $status): LengthAwarePaginator
    {
        $tenants = Tenant::query()
            ->with('subscriptions')
            ->withCount('users')
            ->when($search !== null && $search !== '', function ($query) use ($search): void {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], (string) $search).'%';
                $query->where(fn ($inner) => $inner->where('name', 'like', $like)->orWhere('legal_name', 'like', $like)->orWhere('rfc', 'like', $like));
            })
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        $ids = array_values($tenants->getCollection()->map(fn (Tenant $tenant): int => $tenant->id)->all());
        $hauls = $this->haulsThisMonth($ids);
        $plans = Plan::query()->pluck('name', 'stripe_price_id');

        $tenants->getCollection()->each(function (Tenant $tenant) use ($hauls, $plans): void {
            $subscription = $tenant->subscription('default');
            $tenant->setAttribute('hauls_this_month', $hauls[$tenant->id] ?? 0);
            $tenant->setAttribute('plan_name', $subscription !== null && $subscription->valid() ? $plans->get((string) $subscription->stripe_price, 'Plan sin catálogo') : null);
        });

        return $tenants;
    }

    /**
     * Acarreos no rechazados del mes en curso (UTC) por cliente.
     *
     * @param  list<int>  $tenantIds
     * @return array<int, int>
     */
    public function haulsThisMonth(array $tenantIds): array
    {
        if ($tenantIds === []) {
            return [];
        }

        return Haul::withoutGlobalScopes()
            ->whereIn('tenant_id', $tenantIds)
            ->where('created_at', '>=', CarbonImmutable::now('UTC')->startOfMonth())
            ->where('status', '!=', HaulStatus::Rejected->value)
            ->groupBy('tenant_id')
            ->selectRaw('tenant_id, count(*) as total')
            ->pluck('total', 'tenant_id')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }
}
