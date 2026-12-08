<?php

declare(strict_types=1);

namespace App\Domain\Billing\Support;

use App\Domain\Billing\Models\Plan;
use App\Domain\Hauls\Enums\HaulStatus;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Tenants\Enums\TenantStatus;
use App\Domain\Tenants\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;

/**
 * Situación de cobro de un cliente fuera de la prueba gratuita (COM-03).
 *
 * Modelo de la fase 0: el plan incluye cierta cantidad de acarreos al mes y
 * los créditos cubren lo que exceda. Con saldo en cero la captura no se
 * detiene de inmediato: se registra en negativo hasta `volkeo.credits.overdraft`
 * y se avisa en el panel. El mes se cuenta en la zona horaria del cliente.
 */
final readonly class BillingStatus
{
    private function __construct(
        public bool $onTrial,
        public ?Plan $plan,
        public bool $subscribed,
        public int $haulsThisMonth,
        public int $creditBalance,
        public int $overdraft,
    ) {}

    /**
     * Calcula la situación; cuenta los acarreos con el cliente activo.
     */
    public static function for(Tenant $tenant): self
    {
        $overdraft = max(0, (int) config('volkeo.credits.overdraft'));

        if ($tenant->status === TenantStatus::Trial) {
            return new self(true, null, false, 0, $tenant->credit_balance, $overdraft);
        }

        $subscription = $tenant->subscription('default');
        $subscribed = $subscription !== null && $subscription->valid();
        $plan = $subscribed && $subscription->stripe_price !== null
            ? Plan::query()->where('stripe_price_id', $subscription->stripe_price)->first()
            : null;

        $since = CarbonImmutable::now($tenant->timezone)->startOfMonth()->utc();
        $used = app(TenantContext::class)->run($tenant, fn (): int => Haul::query()
            ->where('created_at', '>=', $since)
            ->where('status', '!=', HaulStatus::Rejected->value)
            ->count());

        return new self(false, $plan, $subscribed, $used, $tenant->credit_balance, $overdraft);
    }

    /**
     * Acarreos incluidos en el plan para este mes.
     */
    public function haulsIncluded(): int
    {
        return $this->plan === null ? 0 : $this->plan->hauls_included;
    }

    /**
     * Acarreos que aún cubre el plan este mes, sin gastar créditos.
     */
    public function includedLeft(): int
    {
        return max(0, $this->haulsIncluded() - $this->haulsThisMonth);
    }

    /**
     * Indica si el próximo acarreo debe descontar un crédito.
     */
    public function nextHaulUsesCredit(): bool
    {
        return ! $this->onTrial && $this->includedLeft() === 0;
    }

    /**
     * Indica si los acarreos del mes, ya contando el recién registrado,
     * rebasan lo incluido en el plan.
     */
    public function exceedsIncluded(): bool
    {
        return ! $this->onTrial && $this->haulsThisMonth > $this->haulsIncluded();
    }

    /**
     * Indica si la captura debe detenerse: sin acarreos incluidos y con el
     * saldo ya en el límite negativo permitido.
     */
    public function captureBlocked(): bool
    {
        return $this->nextHaulUsesCredit() && $this->creditBalance <= -$this->overdraft;
    }

    /**
     * Indica si conviene avisar que el saldo se acabó (o está por acabarse).
     */
    public function lowCredit(): bool
    {
        return $this->nextHaulUsesCredit() && $this->creditBalance <= 0;
    }
}
