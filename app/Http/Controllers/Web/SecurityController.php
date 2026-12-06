<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Página de seguridad de la cuenta: activar 2FA y cambiar contraseña (ACC-02).
 *
 * Las acciones (activar, confirmar, códigos de recuperación) las atienden las
 * rutas de Fortify; esta pantalla solo las presenta.
 */
final class SecurityController extends Controller
{
    public function show(Request $request): View
    {
        return view('security.show', ['user' => $request->user()]);
    }
}
