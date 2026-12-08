<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Billing\Enums\CreditEntryType;
use App\Domain\Billing\Support\CreditLedger;
use App\Domain\Tenants\Models\Tenant;
use App\Support\Audit\AuditLogger;
use Illuminate\Console\Command;

/**
 * Ajuste manual de créditos con motivo (fase 0: tarifa especial pagada por
 * transferencia, cortesía, corrección). Queda en credit_ledger y en la
 * bitácora. Lo reemplazará la pantalla de MASTER (MAS-02).
 */
final class AdjustCredits extends Command
{
    /** @var string */
    protected $signature = 'volkeo:ajustar-creditos
        {cliente : Id del cliente}
        {cantidad : Créditos a sumar (o restar, con signo menos)}
        {--motivo= : Motivo obligatorio, queda en la bitácora}';

    /** @var string */
    protected $description = 'Suma o resta créditos a un cliente con un motivo';

    public function handle(CreditLedger $ledger, AuditLogger $audit): int
    {
        $tenant = Tenant::query()->find((int) $this->argument('cliente'));
        $quantity = filter_var($this->argument('cantidad'), FILTER_VALIDATE_INT);
        $reason = trim((string) $this->option('motivo'));

        if ($tenant === null || $quantity === false || $quantity === 0 || $reason === '') {
            $this->error('Indica un cliente existente, una cantidad distinta de cero y --motivo.');

            return self::FAILURE;
        }

        $entry = $ledger->apply($tenant, CreditEntryType::Adjustment, $quantity, null, ['note' => mb_substr($reason, 0, 255)]);

        $audit->record(
            event: 'credits_adjusted',
            description: "Ajuste manual de {$quantity} créditos: {$reason}",
            subject: $entry,
            properties: ['quantity' => $quantity, 'balance' => $entry?->balance],
            tenantId: $tenant->id,
            log: AuditLogger::BILLING,
        );

        $this->info("Saldo nuevo de {$tenant->name}: ".($entry?->balance ?? $tenant->credit_balance));

        return self::SUCCESS;
    }
}
