<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;

/**
 * Respuesta cuando no se pudo enviar el enlace para recuperar la contraseña.
 *
 * Si el correo no existe, responde lo mismo que cuando sí existe, para no
 * revelar qué correos tienen cuenta en Volkeo (enumeración de usuarios).
 */
final class PasswordResetLinkFailedResponse implements FailedPasswordResetLinkRequestResponse
{
    public function __construct(private readonly string $status) {}

    /**
     * @param  Request  $request
     *
     * @throws ValidationException Si el envío falló por otra razón (por ejemplo, demasiados intentos) y se pidió JSON.
     */
    public function toResponse($request): RedirectResponse
    {
        if ($this->status === Password::INVALID_USER) {
            return back()->with('status', trans(Password::RESET_LINK_SENT));
        }

        if ($request->wantsJson()) {
            throw ValidationException::withMessages(['email' => [trans($this->status)]]);
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => trans($this->status)]);
    }
}
