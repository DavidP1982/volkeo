<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Actions;

use App\Domain\Billing\Actions\RefundHaulCredit;
use App\Domain\Hauls\Enums\HaulStatus;
use App\Domain\Hauls\Exceptions\HaulLockedException;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Hauls\Models\HaulEvent;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Rechaza un acarreo con motivo (ACA-03). No se borra: queda en el listado
 * como rechazado y no entra a los cortes. Si gastó un crédito, se devuelve (COM-03).
 */
final readonly class RejectHaul
{
    public function __construct(
        private RefundHaulCredit $refund,
        private TenantContext $context,
    ) {}

    /**
     * @param  string  $reason  Motivo obligatorio, visible en el historial.
     *
     * @throws HaulLockedException Si el acarreo ya está en un corte.
     */
    public function handle(User $actor, Haul $haul, string $reason): void
    {
        DB::transaction(function () use ($actor, $haul, $reason): void {
            $haul = Haul::query()->lockForUpdate()->findOrFail($haul->id);

            if ($haul->settlement_id !== null) {
                throw HaulLockedException::inSettlement();
            }

            $before = $haul->status->value;
            $haul->status = HaulStatus::Rejected;
            $haul->save();

            HaulEvent::log($haul, HaulEvent::REJECTED, $actor, ['status' => $before], ['status' => HaulStatus::Rejected->value], $reason);

            $tenant = $this->context->get();

            if ($tenant !== null) {
                $this->refund->handle($tenant, $haul, $actor);
            }
        });
    }
}
