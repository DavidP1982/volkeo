<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Actions;

use App\Domain\Billing\Actions\ChargeHaulCredit;
use App\Domain\Hauls\Enums\HaulStatus;
use App\Domain\Hauls\Exceptions\HaulLockedException;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Hauls\Models\HaulEvent;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Marca un acarreo como validado (ACA-03). Queda listo para entrar a un corte.
 * Si estaba rechazado y se le había devuelto el crédito, lo vuelve a cobrar (COM-03).
 */
final readonly class ValidateHaul
{
    public function __construct(
        private ChargeHaulCredit $charge,
        private TenantContext $context,
    ) {}

    /**
     * @throws HaulLockedException Si el acarreo ya está en un corte.
     */
    public function handle(User $actor, Haul $haul, ?string $note = null): void
    {
        DB::transaction(function () use ($actor, $haul, $note): void {
            $haul = Haul::query()->lockForUpdate()->findOrFail($haul->id);

            if ($haul->settlement_id !== null) {
                throw HaulLockedException::inSettlement();
            }

            if ($haul->status === HaulStatus::Validated) {
                return;
            }

            $before = $haul->status->value;
            $haul->status = HaulStatus::Validated;
            $haul->save();

            HaulEvent::log($haul, HaulEvent::VALIDATED, $actor, ['status' => $before], ['status' => HaulStatus::Validated->value], $note);

            $tenant = $this->context->get();

            if ($tenant !== null && $before === HaulStatus::Rejected->value) {
                $this->charge->handle($tenant, $haul, recharge: true, causer: $actor);
            }
        });
    }
}
