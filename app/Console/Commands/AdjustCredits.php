<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Platform\Actions\AdjustTenantCredits;
use App\Domain\Tenants\Models\Tenant;
use Illuminate\Console\Command;

/**
 * Ajuste manual de créditos con motivo (fase 0: tarifa especial pagada por
 * transferencia, cortesía, corrección). Queda en credit_ledger y en la
 * bitácora. Lo mismo hace la pantalla de MASTER (MAS-02).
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

    public function handle(AdjustTenantCredits $adjust): int
    {
        $tenant = Tenant::query()->find((int) $this->argument('cliente'));
        $quantity = filter_var($this->argument('cantidad'), FILTER_VALIDATE_INT);
        $reason = trim((string) $this->option('motivo'));

        if ($tenant === null || $quantity === false || $quantity === 0 || $reason === '') {
            $this->error('Indica un cliente existente, una cantidad distinta de cero y --motivo.');

            return self::FAILURE;
        }

        $entry = $adjust->handle(null, $tenant, $quantity, $reason);

        $this->info("Saldo nuevo de {$tenant->name}: ".($entry->balance ?? $tenant->credit_balance));

        return self::SUCCESS;
    }
}
