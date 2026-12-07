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
 * Marca un borrador como revisado (COR-03): queda listo para autorizar y ya
 * no admite descuentos. Si hay que corregirlo, se regresa a borrador.
 */
final readonly class ReviewSettlement
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @throws ValidationException Si el corte ya no está en borrador.
     */
    public function handle(User $actor, Settlement $settlement): Settlement
    {
        return DB::transaction(function () use ($actor, $settlement): Settlement {
            $settlement = SettlementLock::acquire($settlement, [SettlementStatus::Draft], 'Solo se revisa un corte en borrador.');

            $settlement->status = SettlementStatus::Reviewed;
            $settlement->reviewed_by = $actor->id;
            $settlement->reviewed_at = now()->toImmutable();
            $settlement->save();

            $this->audit->record(
                event: 'settlement_reviewed',
                description: "Marcó como revisado el corte {$settlement->folio()} de {$settlement->payeeName()}",
                causer: $actor,
                subject: $settlement,
                properties: ['net_amount' => $settlement->net_amount],
                log: AuditLogger::SETTLEMENTS,
            );

            return $settlement;
        });
    }
}
