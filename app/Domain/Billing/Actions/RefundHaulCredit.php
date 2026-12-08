<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Enums\CreditEntryType;
use App\Domain\Billing\Models\CreditLedgerEntry;
use App\Domain\Billing\Support\CreditLedger;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;

/**
 * Devuelve el crédito de un acarreo rechazado (COM-03). Si el acarreo no
 * gastó crédito (estaba dentro del plan o de la prueba) no hace nada.
 */
final readonly class RefundHaulCredit
{
    public function __construct(private CreditLedger $ledger) {}

    public function handle(Tenant $tenant, Haul $haul, ?User $causer = null): void
    {
        $charges = $this->count($haul, CreditEntryType::Consumption);
        $refunds = $this->count($haul, CreditEntryType::Refund);

        if ($charges <= $refunds) {
            return;
        }

        $this->ledger->apply(
            $tenant,
            CreditEntryType::Refund,
            1,
            'haul:'.$haul->id.':'.($refunds + 1),
            ['haul_id' => $haul->id, 'note' => 'Acarreo rechazado'],
            $causer,
        );
    }

    private function count(Haul $haul, CreditEntryType $type): int
    {
        return CreditLedgerEntry::query()
            ->where('haul_id', $haul->id)
            ->where('type', $type->value)
            ->count();
    }
}
