<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Actions;

use App\Domain\Settlements\Models\Settlement;
use App\Domain\Settlements\Models\SettlementDeduction;
use App\Domain\Settlements\Support\Decimal;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Agrega un descuento a un corte en borrador (COR-02): anticipo, diésel, etc.
 */
final readonly class AddSettlementDeduction
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array{concept: string, amount: string}  $data
     *
     * @throws ValidationException Si el corte no está en borrador o el neto quedaría negativo.
     */
    public function handle(User $actor, Settlement $settlement, array $data): SettlementDeduction
    {
        return DB::transaction(function () use ($actor, $settlement, $data): SettlementDeduction {
            $settlement = Settlement::query()->lockForUpdate()->findOrFail($settlement->id);

            if (! $settlement->isDraft()) {
                throw ValidationException::withMessages(['concept' => 'Solo se agregan descuentos a un corte en borrador.']);
            }

            $amountCents = Decimal::toScaled($data['amount'], 2);
            if ($amountCents > Decimal::toScaled($settlement->net_amount, 2)) {
                throw ValidationException::withMessages(['amount' => 'El descuento no puede ser mayor que el neto a pagar.']);
            }

            $deduction = SettlementDeduction::query()->create([
                'settlement_id' => $settlement->id,
                'concept' => $data['concept'],
                'amount' => Decimal::fromScaled($amountCents, 2),
                'user_id' => $actor->id,
            ]);

            $settlement->refreshDeductions();

            $this->audit->record(
                event: 'settlement_deduction_added',
                description: "Agregó un descuento de \${$deduction->amount} ({$deduction->concept}) al corte {$settlement->folio()}",
                causer: $actor,
                subject: $settlement,
                properties: ['concept' => $deduction->concept, 'amount' => $deduction->amount],
                log: AuditLogger::SETTLEMENTS,
            );

            return $deduction;
        });
    }
}
