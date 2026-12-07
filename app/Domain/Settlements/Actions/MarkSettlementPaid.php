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
 * Marca como pagado un corte autorizado (COR-03). Es el estatus final: un
 * corte pagado no se cancela.
 */
final readonly class MarkSettlementPaid
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  string|null  $reference  Referencia del pago (transferencia, cheque…).
     *
     * @throws ValidationException Si el corte no está autorizado.
     */
    public function handle(User $actor, Settlement $settlement, ?string $reference): Settlement
    {
        return DB::transaction(function () use ($actor, $settlement, $reference): Settlement {
            $settlement = SettlementLock::acquire($settlement, [SettlementStatus::Authorized], 'Solo se marca como pagado un corte autorizado.');

            $settlement->status = SettlementStatus::Paid;
            $settlement->paid_by = $actor->id;
            $settlement->paid_at = now()->toImmutable();
            $settlement->payment_reference = $reference;
            $settlement->save();

            $this->audit->record(
                event: 'settlement_paid',
                description: "Marcó como pagado el corte {$settlement->folio()} de {$settlement->payeeName()} por \${$settlement->net_amount}",
                causer: $actor,
                subject: $settlement,
                properties: ['net_amount' => $settlement->net_amount, 'reference' => $reference],
                log: AuditLogger::SETTLEMENTS,
            );

            return $settlement;
        });
    }
}
