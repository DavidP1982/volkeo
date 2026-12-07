<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Actions;

use App\Domain\Settlements\Models\Settlement;
use App\Domain\Settlements\Models\SettlementDeduction;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Quita un descuento de un corte en borrador (COR-02).
 *
 * Un descuento de un corte en borrador sí se borra, porque el corte aún no
 * vale; la bitácora conserva qué se quitó y quién lo hizo.
 */
final readonly class RemoveSettlementDeduction
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @throws ValidationException Si el corte ya no está en borrador.
     */
    public function handle(User $actor, Settlement $settlement, SettlementDeduction $deduction): void
    {
        DB::transaction(function () use ($actor, $settlement, $deduction): void {
            $settlement = Settlement::query()->lockForUpdate()->findOrFail($settlement->id);

            if (! $settlement->isDraft()) {
                throw ValidationException::withMessages(['concept' => 'Solo se quitan descuentos de un corte en borrador.']);
            }

            $deduction->delete();
            $settlement->refreshDeductions();

            $this->audit->record(
                event: 'settlement_deduction_removed',
                description: "Quitó el descuento de \${$deduction->amount} ({$deduction->concept}) del corte {$settlement->folio()}",
                causer: $actor,
                subject: $settlement,
                properties: ['concept' => $deduction->concept, 'amount' => $deduction->amount],
                log: AuditLogger::SETTLEMENTS,
            );
        });
    }
}
