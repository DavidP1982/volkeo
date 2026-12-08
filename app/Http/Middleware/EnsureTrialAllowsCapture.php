<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Tenants\Support\TrialStatus;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Detiene la captura cuando terminó la prueba gratuita (COM-02).
 *
 * Responde 402: el celular conserva los acarreos en su cola y los envía en
 * cuanto el cliente contrate un plan. Va después de AuthenticateDevice, que
 * ya fijó el cliente activo. El límite se revisa por petición, así que un
 * lote puede pasar unos acarreos del tope; es aceptable para una prueba.
 */
final class EnsureTrialAllowsCapture
{
    public function __construct(private readonly TenantContext $context) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->context->get();

        if ($tenant !== null && TrialStatus::for($tenant)->expired()) {
            return new JsonResponse([
                'message' => 'La prueba gratuita terminó. Pide al administrador que contrate un plan; los acarreos guardados se enviarán después.',
            ], 402);
        }

        return $next($request);
    }
}
