<?php

declare(strict_types=1);

namespace App\Domain\Platform\Actions;

use App\Domain\Billing\Enums\CreditEntryType;
use App\Domain\Billing\Models\CreditLedgerEntry;
use App\Domain\Billing\Support\CreditLedger;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use App\Support\Audit\AuditLogger;

/**
 * Ajuste manual de créditos con motivo (MAS-02): tarifa especial pagada por
 * transferencia, cortesía o corrección. Queda en los movimientos del cliente
 * y en la bitácora.
 */
final readonly class AdjustTenantCredits
{
    public function __construct(
        private CreditLedger $ledger,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  int  $quantity  Positivo suma, negativo resta. Nunca cero.
     */
    public function handle(?User $actor, Tenant $tenant, int $quantity, string $reason): ?CreditLedgerEntry
    {
        $entry = $this->ledger->apply($tenant, CreditEntryType::Adjustment, $quantity, null, ['note' => mb_substr($reason, 0, 255)], $actor);

        $this->audit->record(
            event: 'credits_adjusted',
            description: "Ajuste manual de {$quantity} créditos: {$reason}",
            causer: $actor,
            subject: $entry,
            properties: ['quantity' => $quantity, 'balance' => $entry?->balance],
            tenantId: $tenant->id,
            log: AuditLogger::BILLING,
        );

        return $entry;
    }
}
