<?php

declare(strict_types=1);

namespace App\Domain\Billing\Support;

use App\Domain\Billing\Enums\CreditEntryType;
use App\Domain\Billing\Models\CreditLedgerEntry;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Única puerta para mover créditos de un cliente (COM-03).
 *
 * Bloquea el renglón del cliente, calcula el saldo nuevo y guarda el
 * movimiento con ese saldo, todo en una transacción. Una referencia repetida
 * (el mismo pago de Stripe que llega dos veces) no vuelve a sumar.
 */
final readonly class CreditLedger
{
    public function __construct(private TenantContext $context) {}

    /**
     * Registra un movimiento.
     *
     * @param  int  $quantity  Positivo suma créditos, negativo los resta.
     * @param  string|null  $reference  Llave de idempotencia por cliente y tipo (id de la sesión de Stripe, haul:15:1...).
     * @param  array{haul_id?: int|null, credit_pack_id?: int|null, user_id?: int|null, note?: string|null}  $details
     * @return CreditLedgerEntry|null El movimiento, o null si la referencia ya estaba registrada.
     */
    public function apply(
        Tenant $tenant,
        CreditEntryType $type,
        int $quantity,
        ?string $reference = null,
        array $details = [],
        ?User $causer = null,
    ): ?CreditLedgerEntry {
        return $this->context->run($tenant, function () use ($tenant, $type, $quantity, $reference, $details, $causer): ?CreditLedgerEntry {
            try {
                return DB::transaction(function () use ($tenant, $type, $quantity, $reference, $details, $causer): ?CreditLedgerEntry {
                    if ($reference !== null && $this->exists($type, $reference)) {
                        return null;
                    }

                    $locked = Tenant::query()->lockForUpdate()->findOrFail($tenant->id);
                    $balance = $locked->credit_balance + $quantity;

                    $locked->forceFill(['credit_balance' => $balance])->save();
                    $tenant->setAttribute('credit_balance', $balance);

                    $entry = new CreditLedgerEntry;
                    $entry->forceFill([
                        'type' => $type,
                        'quantity' => $quantity,
                        'balance' => $balance,
                        'reference' => $reference,
                        'haul_id' => $details['haul_id'] ?? null,
                        'credit_pack_id' => $details['credit_pack_id'] ?? null,
                        'user_id' => $details['user_id'] ?? $causer?->id,
                        'note' => $details['note'] ?? null,
                    ])->save();

                    return $entry;
                });
            } catch (UniqueConstraintViolationException) {
                // Otro proceso registró la misma referencia un instante antes.
                return null;
            }
        });
    }

    /**
     * Indica si ya existe un movimiento con esa referencia en el cliente activo.
     */
    private function exists(CreditEntryType $type, string $reference): bool
    {
        return CreditLedgerEntry::query()
            ->where('type', $type->value)
            ->where('reference', $reference)
            ->exists();
    }
}
