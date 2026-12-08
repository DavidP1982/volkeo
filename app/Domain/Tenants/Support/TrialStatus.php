<?php

declare(strict_types=1);

namespace App\Domain\Tenants\Support;

use App\Domain\Hauls\Models\Haul;
use App\Domain\Tenants\Enums\TenantStatus;
use App\Domain\Tenants\Models\Tenant;
use App\Support\Tenancy\TenantContext;

/**
 * Estado de la prueba gratuita de un cliente (COM-02).
 *
 * La prueba dura `volkeo.trial.days` días o `volkeo.trial.hauls` acarreos,
 * lo que ocurra primero. Al terminar, la captura se detiene hasta contratar
 * un plan (COM-03); consultar, validar y cortar lo ya registrado sigue igual.
 */
final readonly class TrialStatus
{
    private function __construct(
        public bool $onTrial,
        public ?int $daysLeft,
        public int $haulsUsed,
        public int $haulsLimit,
    ) {}

    /**
     * Calcula el estado; cuenta los acarreos con el cliente activo.
     */
    public static function for(Tenant $tenant): self
    {
        if ($tenant->status !== TenantStatus::Trial) {
            return new self(false, null, 0, 0);
        }

        $endsAt = $tenant->trial_ends_at;
        // Sin fecha de fin (clientes anteriores a COM-01) solo cuenta el tope de acarreos.
        $daysLeft = $endsAt === null ? null : (int) max(0, ceil(now()->diffInSeconds($endsAt, false) / 86400));
        $used = app(TenantContext::class)->run($tenant, fn (): int => Haul::query()->count());

        return new self(true, $daysLeft, $used, (int) config('volkeo.trial.hauls'));
    }

    /**
     * Indica si la prueba ya terminó por fecha o por número de acarreos.
     */
    public function expired(): bool
    {
        return $this->onTrial && (($this->daysLeft !== null && $this->daysLeft <= 0) || $this->haulsUsed >= $this->haulsLimit);
    }

    public function haulsLeft(): int
    {
        return max(0, $this->haulsLimit - $this->haulsUsed);
    }
}
