<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Obliga a activar 2FA a quien lo requiere antes de usar el panel (ACC-02).
 *
 * Mientras no lo active, cualquier pantalla protegida lo lleva a la página
 * de seguridad para configurarlo.
 */
final class EnsureTwoFactorIsEnabled
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->requiresTwoFactor() && ! $user->hasEnabledTwoFactorAuthentication()) {
            return redirect()->route('security.show')
                ->with('status', 'two-factor-required');
        }

        return $next($request);
    }
}
