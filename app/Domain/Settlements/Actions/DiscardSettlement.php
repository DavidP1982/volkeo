<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Actions;

use App\Domain\Hauls\Models\Haul;
use App\Domain\Settlements\Enums\SettlementStatus;
use App\Domain\Settlements\Models\Settlement;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Descarta un corte en borrador y libera sus acarreos (COR-02).
 *
 * El corte no se borra: queda cancelado, con sus líneas, para la bitácora.
 * Los acarreos quedan libres para entrar en un nuevo corte.
 */
final readonly class DiscardSettlement
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @throws ValidationException Si el corte ya no está en borrador.
     */
    public function handle(User $actor, Settlement $settlement, string $reason): Settlement
    {
        return DB::transaction(function () use ($actor, $settlement, $reason): Settlement {
            $settlement = Settlement::query()->lockForUpdate()->findOrFail($settlement->id);

            if (! $settlement->isDraft()) {
                throw ValidationException::withMessages([
                    'settlement' => 'Solo se puede descartar un corte en borrador.',
                ]);
            }

            Haul::query()->where('settlement_id', $settlement->id)->update(['settlement_id' => null]);

            $settlement->status = SettlementStatus::Cancelled;
            $settlement->cancelled_by = $actor->id;
            $settlement->cancelled_at = now()->toImmutable();
            $settlement->cancel_reason = $reason;
            $settlement->save();

            $this->audit->record(
                event: 'settlement_discarded',
                description: "Descartó el corte {$settlement->folio()} de {$settlement->payeeName()}",
                causer: $actor,
                subject: $settlement,
                properties: ['reason' => $reason, 'trips' => $settlement->trips],
                log: AuditLogger::SETTLEMENTS,
            );

            return $settlement;
        });
    }
}
