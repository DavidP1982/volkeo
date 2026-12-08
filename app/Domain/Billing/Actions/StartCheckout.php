<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Exceptions\BillingUnavailableException;
use App\Domain\Billing\Models\CreditPack;
use App\Domain\Billing\Models\Plan;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Laravel\Cashier\Checkout;
use Stripe\Exception\ApiErrorException;

/**
 * Abre la página de pago de Stripe para contratar un plan o comprar un
 * paquete de créditos (COM-03).
 *
 * Los datos de la tarjeta nunca pasan por Volkeo. Stripe ofrece tarjeta,
 * Google Pay y Apple Pay (y OXXO en paquetes, si está activo en la cuenta)
 * según los métodos de pago encendidos en su panel. El plan o los créditos
 * se activan después, con el webhook firmado, nunca con la redirección de
 * regreso.
 */
final readonly class StartCheckout
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @throws BillingUnavailableException Si Stripe no está configurado, el plan no está disponible o Stripe falla.
     */
    public function subscribe(User $actor, Tenant $tenant, Plan $plan): Checkout
    {
        $this->ensureConfigured();

        if (! $plan->is_active) {
            throw new BillingUnavailableException('Ese plan ya no está disponible.');
        }

        if ($tenant->subscribed('default')) {
            throw new BillingUnavailableException('Ya tienes un plan activo. Para cambiarlo, escríbenos.');
        }

        try {
            $checkout = $tenant->newSubscription('default', $plan->stripe_price_id)->checkout(
                [
                    'success_url' => route('billing.index', ['pago' => 'plan']),
                    'cancel_url' => route('billing.index', ['pago' => 'cancelado']),
                    'locale' => 'es-419',
                    'client_reference_id' => (string) $tenant->id,
                    'subscription_data' => ['metadata' => ['tenant_id' => (string) $tenant->id, 'plan_id' => (string) $plan->id]],
                ],
                $this->customerOptions($actor),
            );
        } catch (ApiErrorException $exception) {
            throw BillingUnavailableException::stripe($exception);
        }

        $this->audit->record(
            event: 'checkout_started',
            description: "Abrió el pago del plan {$plan->name}.",
            causer: $actor,
            subject: $plan,
            properties: ['plan_id' => $plan->id],
            log: AuditLogger::BILLING,
        );

        return $checkout;
    }

    /**
     * @throws BillingUnavailableException Si Stripe no está configurado, el paquete no está disponible o Stripe falla.
     */
    public function buyCredits(User $actor, Tenant $tenant, CreditPack $pack): Checkout
    {
        $this->ensureConfigured();

        if (! $pack->is_active) {
            throw new BillingUnavailableException('Ese paquete ya no está disponible.');
        }

        $metadata = [
            'volkeo_purpose' => 'credits',
            'tenant_id' => (string) $tenant->id,
            'credit_pack_id' => (string) $pack->id,
        ];

        try {
            $checkout = $tenant->checkout(
                [$pack->stripe_price_id => 1],
                [
                    'mode' => 'payment',
                    'success_url' => route('billing.index', ['pago' => 'creditos']),
                    'cancel_url' => route('billing.index', ['pago' => 'cancelado']),
                    'locale' => 'es-419',
                    'client_reference_id' => (string) $tenant->id,
                    'metadata' => $metadata,
                    'payment_intent_data' => ['metadata' => $metadata],
                ],
                $this->customerOptions($actor),
            );
        } catch (ApiErrorException $exception) {
            throw BillingUnavailableException::stripe($exception);
        }

        $this->audit->record(
            event: 'checkout_started',
            description: "Abrió el pago del paquete {$pack->name}.",
            causer: $actor,
            subject: $pack,
            properties: ['credit_pack_id' => $pack->id],
            log: AuditLogger::BILLING,
        );

        return $checkout;
    }

    /**
     * @throws BillingUnavailableException
     */
    private function ensureConfigured(): void
    {
        if (! is_string(config('cashier.secret')) || config('cashier.secret') === '') {
            throw new BillingUnavailableException('El cobro en línea aún no está disponible. Escríbenos para contratar.');
        }
    }

    /**
     * Datos para crear el cliente en Stripe la primera vez: el correo de quien paga.
     *
     * @return array{email: string, preferred_locales: list<string>}
     */
    private function customerOptions(User $actor): array
    {
        return ['email' => $actor->email, 'preferred_locales' => ['es-419']];
    }
}
