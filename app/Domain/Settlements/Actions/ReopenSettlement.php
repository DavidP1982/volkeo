<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Actions;

use App\Domain\Settlements\Enums\SettlementStatus;
use App\Domain\Settlements\Models\Settlement;
use App\Domain\Settlements\Support\SettlementLock;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Regresa a borrador un corte revisado que aún no se autoriza (COR-03), por
 * ejemplo para corregir un descuento. Borra la marca de revisión.
 */
final readonly class ReopenSettlement
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @throws ValidationException Si el corte no está revisado.
     */
    public function handle(User $actor, Settlement $settlement, string $reason): Settlement
    {
        return DB::transaction(function () use ($actor, $settlement, $reason): Settlement {
            $settlement = SettlementLock::acquire($settlement, [SettlementStatus::Reviewed], 'Solo se regresa a borrador un corte revisado.');

            $settlement->status = SettlementStatus::Draft;
            $settlement->reviewed_by = null;
            $settlement->reviewed_at = null;
            $settlement->save();

            $this->audit->record(
                event: 'settlement_reopened',
                description: "Regresó a borrador el corte {$settlement->folio()}",
                causer: $actor,
                subject: $settlement,
                properties: ['reason' => $reason],
                log: AuditLogger::SETTLEMENTS,
            );

            return $settlement;
        });
    }
}
