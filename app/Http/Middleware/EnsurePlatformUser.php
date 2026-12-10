<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Solo el equipo de Volkeo (MASTER y soporte) entra al panel de plataforma (MAS-01).
 * Un usuario de un cliente recibe 403 aunque sea su administrador.
 */
final class EnsurePlatformUser
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->can('platform.view') ?? false, 403);

        return $next($request);
    }
}
