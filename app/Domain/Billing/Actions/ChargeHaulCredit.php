<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Enums\CreditEntryType;
use App\Domain\Billing\Models\CreditLedgerEntry;
use App\Domain\Billing\Support\BillingStatus;
use App\Domain\Billing\Support\CreditLedger;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;

/**
 * Descuenta un crédito por un acarreo que rebasa lo incluido en el plan (COM-03).
 *
 * Se llama al registrar el acarreo y al volver a validar uno que se había
 * rechazado. En la prueba gratuita no descuenta nada (COM-02 tiene su tope).
 * Nunca detiene el registro: el saldo puede quedar en negativo; el límite se
 * revisa antes, en EnsureBillingAllowsCapture.
 */
final readonly class ChargeHaulCredit
{
    public function __construct(private CreditLedger $ledger) {}

    /**
     * @param  bool  $recharge  true al volver a validar un acarreo rechazado: solo cobra si antes se devolvió su crédito.
     */
    public function handle(Tenant $tenant, Haul $haul, bool $recharge = false, ?User $causer = null): void
    {
        $charges = $this->count($haul, CreditEntryType::Consumption);
        $refunds = $this->count($haul, CreditEntryType::Refund);

        if ($recharge) {
            // Solo los acarreos que alguna vez pagaron crédito y hoy lo tienen devuelto.
            if ($charges === 0 || $charges > $refunds) {
                return;
            }
        } elseif ($charges > 0 || ! BillingStatus::for($tenant)->exceedsIncluded()) {
            return;
        }

        $this->ledger->apply(
            $tenant,
            CreditEntryType::Consumption,
            -1,
            'haul:'.$haul->id.':'.($charges + 1),
            ['haul_id' => $haul->id],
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
