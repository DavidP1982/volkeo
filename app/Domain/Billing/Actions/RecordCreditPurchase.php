<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Enums\CreditEntryType;
use App\Domain\Billing\Models\CreditPack;
use App\Domain\Billing\Support\CreditLedger;
use App\Domain\Tenants\Models\Tenant;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\Log;
use Laravel\Cashier\Cashier;

/**
 * Suma los créditos de un paquete cuando Stripe confirma el pago (COM-03).
 *
 * Solo se llama desde el webhook firmado. Revisa que la sesión sea una compra
 * de créditos de Volkeo, que el cliente de Stripe sea el mismo de los
 * metadatos y que el importe cobrado sea el precio del paquete. La misma
 * sesión no suma dos veces.
 */
final readonly class RecordCreditPurchase
{
    public function __construct(
        private CreditLedger $ledger,
        private ActivateTenant $activate,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $session  Objeto checkout.session tal como lo manda Stripe.
     * @return bool true si se sumaron créditos.
     */
    public function handle(array $session): bool
    {
        $metadata = is_array($session['metadata'] ?? null) ? $session['metadata'] : [];

        if (($metadata['volkeo_purpose'] ?? null) !== 'credits' || ($session['payment_status'] ?? null) !== 'paid') {
            return false;
        }

        $sessionId = is_string($session['id'] ?? null) ? $session['id'] : null;
        $customer = is_string($session['customer'] ?? null) ? $session['customer'] : null;
        $tenant = $customer === null ? null : Cashier::findBillable($customer);
        $pack = CreditPack::query()->find((int) ($metadata['credit_pack_id'] ?? 0));

        if ($sessionId === null || ! $tenant instanceof Tenant || $pack === null
            || (string) $tenant->id !== (string) ($metadata['tenant_id'] ?? '')
            || (int) ($session['amount_total'] ?? -1) !== $pack->priceInCents()
            || strtolower((string) ($session['currency'] ?? '')) !== strtolower($pack->currency)) {
            Log::warning('Pago de créditos de Stripe que no coincide con un paquete; no se suman créditos.', [
                'session' => $sessionId,
                'customer' => $customer,
            ]);

            return false;
        }

        $entry = $this->ledger->apply(
            $tenant,
            CreditEntryType::Purchase,
            $pack->credits,
            $sessionId,
            ['credit_pack_id' => $pack->id, 'note' => $pack->name],
        );

        if ($entry === null) {
            return false;
        }

        $this->activate->handle($tenant);

        $this->audit->record(
            event: 'credits_purchased',
            description: "Compra de {$pack->credits} créditos ({$pack->name}).",
            subject: $entry,
            properties: ['credits' => $pack->credits, 'balance' => $entry->balance, 'stripe_session' => $sessionId],
            tenantId: $tenant->id,
            log: AuditLogger::BILLING,
        );

        return true;
    }
}
