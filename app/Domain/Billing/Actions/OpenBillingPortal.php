<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Exceptions\BillingUnavailableException;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Stripe\Exception\ApiErrorException;

/**
 * Abre el portal de facturación de Stripe (COM-04): cambiar la tarjeta, ver
 * los pagos, descargar facturas y recibos, y cancelar el plan.
 *
 * Lo que el cliente cambie ahí regresa a Volkeo por el webhook firmado
 * (por ejemplo, una cancelación). Qué permite el portal se configura en el
 * panel de Stripe (ver docs/cobro.md).
 */
final readonly class OpenBillingPortal
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @return string URL de un solo uso del portal.
     *
     * @throws BillingUnavailableException Si Stripe no está configurado, el cliente aún no ha pagado o Stripe falla.
     */
    public function handle(User $actor, Tenant $tenant): string
    {
        BillingUnavailableException::unlessConfigured();

        if (! $tenant->hasStripeId()) {
            throw new BillingUnavailableException('Aún no hay pagos registrados. El portal se habilita después de tu primer pago.');
        }

        try {
            $url = $tenant->billingPortalUrl(route('billing.index'), ['locale' => 'es-419']);
        } catch (ApiErrorException $exception) {
            throw BillingUnavailableException::stripe($exception);
        }

        $this->audit->record(
            event: 'billing_portal_opened',
            description: 'Abrió el portal de facturación de Stripe.',
            causer: $actor,
            subject: $tenant,
            log: AuditLogger::BILLING,
        );

        return $url;
    }
}
