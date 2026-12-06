<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fija el cliente activo a partir del usuario que inició sesión en el panel.
 *
 * Los usuarios de plataforma (MASTER y soporte) no tienen cliente y quedan
 * sin cliente activo: solo ven datos de clientes desde el módulo Platform.
 */
final class IdentifyTenant
{
    public function __construct(private readonly TenantContext $context) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->tenant !== null) {
            $this->context->set($user->tenant);
        }

        return $next($request);
    }
}
