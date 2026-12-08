<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Billing\Support\BillingStatus;
use App\Domain\Tenants\Support\TrialStatus;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Detiene la captura cuando el cliente ya no tiene con qué pagarla.
 *
 * - Prueba gratuita vencida (COM-02).
 * - Sin acarreos incluidos en el plan este mes y con el saldo de créditos en
 *   el límite negativo permitido (COM-03). Antes de llegar ahí la captura
 *   sigue: detener un acarreo en campo cuesta más que el adeudo.
 *
 * Responde 402: el celular conserva los acarreos en su cola y los envía en
 * cuanto el cliente pague. Va después de AuthenticateDevice, que ya fijó el
 * cliente activo. Se revisa por petición, así que un lote puede pasar unos
 * acarreos del límite; es aceptable.
 */
final class EnsureBillingAllowsCapture
{
    public function __construct(private readonly TenantContext $context) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->context->get();

        if ($tenant === null) {
            return $next($request);
        }

        if (TrialStatus::for($tenant)->expired()) {
            return $this->paymentRequired('La prueba gratuita terminó. Pide al administrador que contrate un plan; los acarreos guardados se enviarán después.');
        }

        if (BillingStatus::for($tenant)->captureBlocked()) {
            return $this->paymentRequired('Se acabaron los créditos de acarreo. Pide al administrador que compre un paquete; los acarreos guardados se enviarán después.');
        }

        return $next($request);
    }

    private function paymentRequired(string $message): JsonResponse
    {
        return new JsonResponse(['message' => $message], 402);
    }
}
