<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Actions;

use App\Domain\Hauls\Models\Haul;
use App\Domain\Settlements\Enums\SettlementStatus;
use App\Domain\Settlements\Models\Settlement;
use App\Domain\Settlements\Support\SettlementLock;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cancela un corte y libera sus acarreos (COR-02, COR-03).
 *
 * En borrador o revisado es "descartar". Un corte autorizado no se edita: se
 * cancela y se genera otro (fase 0), y ambos quedan en la bitácora. El corte
 * no se borra: queda cancelado, con sus líneas. Un corte pagado no se cancela.
 */
final readonly class CancelSettlement
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @throws ValidationException Si el corte ya está pagado o cancelado.
     */
    public function handle(User $actor, Settlement $settlement, string $reason): Settlement
    {
        return DB::transaction(function () use ($actor, $settlement, $reason): Settlement {
            $settlement = SettlementLock::acquire(
                $settlement,
                [SettlementStatus::Draft, SettlementStatus::Reviewed, SettlementStatus::Authorized],
                'Un corte pagado o ya cancelado no se puede cancelar.',
            );
            $wasAuthorized = $settlement->status === SettlementStatus::Authorized;
            $previous = $settlement->status->value;

            Haul::query()->where('settlement_id', $settlement->id)->update(['settlement_id' => null]);

            $settlement->status = SettlementStatus::Cancelled;
            $settlement->cancelled_by = $actor->id;
            $settlement->cancelled_at = now()->toImmutable();
            $settlement->cancel_reason = $reason;
            $settlement->save();

            $this->audit->record(
                event: $wasAuthorized ? 'settlement_cancelled' : 'settlement_discarded',
                description: ($wasAuthorized ? 'Canceló el corte autorizado ' : 'Descartó el corte ')
                    ."{$settlement->folio()} de {$settlement->payeeName()}",
                causer: $actor,
                subject: $settlement,
                properties: ['reason' => $reason, 'trips' => $settlement->trips, 'previous_status' => $previous],
                log: AuditLogger::SETTLEMENTS,
            );

            return $settlement;
        });
    }
}
