<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Identity\Actions\AcceptInvitation;
use App\Domain\Identity\Models\UserInvitation;
use App\Http\Controllers\Controller;
use App\Http\Requests\AcceptInvitationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Pantallas para aceptar una invitación y crear el usuario (ACC-05).
 */
final class InvitationController extends Controller
{
    /**
     * Muestra el formulario para elegir contraseña, o un aviso si el enlace ya no sirve.
     */
    public function show(string $token): View|Response
    {
        $invitation = UserInvitation::findByToken($token);

        if ($invitation === null || ! $invitation->isUsable()) {
            return response()->view('invitations.invalid', status: 410);
        }

        return view('invitations.accept', [
            'invitation' => $invitation,
            'token' => $token,
        ]);
    }

    /**
     * Crea el usuario, inicia su sesión y lo lleva al panel.
     */
    public function store(AcceptInvitationRequest $request, string $token, AcceptInvitation $accept): RedirectResponse|Response
    {
        $invitation = UserInvitation::findByToken($token);

        if ($invitation === null || ! $invitation->isUsable()) {
            return response()->view('invitations.invalid', status: 410);
        }

        $user = $accept->handle($invitation, $request->string('password')->toString());

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('panel');
    }
}
