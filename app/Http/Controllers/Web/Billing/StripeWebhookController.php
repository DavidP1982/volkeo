<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Billing;

use App\Domain\Billing\Actions\ActivateTenant;
use App\Domain\Billing\Actions\RecordCreditPurchase;
use App\Domain\Tenants\Models\Tenant;
use Laravel\Cashier\Http\Controllers\WebhookController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Avisos firmados de Stripe (COM-03).
 *
 * Cashier sincroniza la suscripción (alta, cambio, cancelación). Aquí se
 * agrega: terminar la prueba gratuita al contratar y sumar créditos cuando el
 * pago de un paquete se confirma, también los pagos diferidos como OXXO.
 * La firma la exige VerifyStripeWebhook en la ruta.
 */
final class StripeWebhookController extends WebhookController
{
    /**
     * Sin el constructor de Cashier: la firma se revisa siempre en la ruta,
     * aunque falte el secreto (en ese caso se rechaza).
     */
    public function __construct() {}

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function handleCustomerSubscriptionCreated(array $payload): Response
    {
        $response = parent::handleCustomerSubscriptionCreated($payload);
        $this->activateIfPaying($payload);

        return $response;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function handleCustomerSubscriptionUpdated(array $payload): ?Response
    {
        $response = parent::handleCustomerSubscriptionUpdated($payload);
        $this->activateIfPaying($payload);

        return $response;
    }

    /**
     * Pago de Checkout terminado: con tarjeta, Google Pay o Apple Pay ya viene pagado.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function handleCheckoutSessionCompleted(array $payload): Response
    {
        app(RecordCreditPurchase::class)->handle($this->object($payload));

        return $this->successMethod();
    }

    /**
     * Pago diferido (OXXO) que se confirmó después.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function handleCheckoutSessionAsyncPaymentSucceeded(array $payload): Response
    {
        app(RecordCreditPurchase::class)->handle($this->object($payload));

        return $this->successMethod();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function activateIfPaying(array $payload): void
    {
        $subscription = $this->object($payload);
        $customer = $subscription['customer'] ?? null;

        if (! is_string($customer) || ! in_array($subscription['status'] ?? null, ['active', 'trialing', 'past_due'], true)) {
            return;
        }

        $tenant = $this->getUserByStripeId($customer);

        if ($tenant instanceof Tenant) {
            app(ActivateTenant::class)->handle($tenant);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function object(array $payload): array
    {
        $data = $payload['data'] ?? null;
        $object = is_array($data) ? ($data['object'] ?? null) : null;

        /** @var array<string, mixed> */
        return is_array($object) ? $object : [];
    }
}
