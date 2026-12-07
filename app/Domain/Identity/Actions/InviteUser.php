<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Identity\Models\UserInvitation;
use App\Domain\Identity\Notifications\UserInvitationNotification;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Invita a una persona a crear su usuario en un cliente (ACC-05).
 *
 * Genera un token aleatorio, guarda solo su hash y envía por correo un
 * enlace que vence en 72 horas. Una invitación anterior pendiente para el
 * mismo correo y cliente se reemplaza.
 */
final class InviteUser
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  Tenant  $tenant  Cliente al que pertenecerá el usuario.
     * @param  string  $email  Correo de la persona invitada.
     * @param  string  $name  Nombre de la persona invitada.
     * @param  DefaultRole  $role  Rol que recibirá al aceptar.
     * @param  User|null  $invitedBy  Quién invita; null si lo hace el sistema.
     * @param  list<int>  $siteIds  Sitios que recibirá al aceptar (ROL-03); ya validados del mismo cliente.
     *
     * @throws ValidationException Si el correo ya tiene usuario en Volkeo o no se pudo enviar el correo.
     */
    public function handle(Tenant $tenant, string $email, string $name, DefaultRole $role, ?User $invitedBy = null, array $siteIds = []): UserInvitation
    {
        $email = Str::lower(trim($email));

        if (User::query()->where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'email' => __('Ya existe un usuario con ese correo.'),
            ]);
        }

        UserInvitation::query()
            ->where('tenant_id', $tenant->id)
            ->where('email', $email)
            ->whereNull('accepted_at')
            ->delete();

        $token = Str::random(64);

        $invitation = new UserInvitation([
            'email' => $email,
            'name' => $name,
            'role' => $role,
            'site_ids' => array_values(array_unique($siteIds)),
            'expires_at' => now()->addHours(UserInvitation::VALID_HOURS),
        ]);
        $invitation->tenant_id = $tenant->id;
        $invitation->invited_by = $invitedBy?->id;
        $invitation->token_hash = UserInvitation::hashToken($token);
        $invitation->save();

        $this->audit->record(
            'invitation_sent',
            "Invitó a {$email} con el rol {$role->label()}",
            causer: $invitedBy,
            subject: $invitation,
            tenantId: $tenant->id,
        );

        try {
            Notification::route('mail', $email)
                ->notify(new UserInvitationNotification($invitation, $token));
        } catch (TransportExceptionInterface $exception) {
            // La invitación queda pendiente: se puede reenviar cuando el correo funcione.
            report($exception);

            throw ValidationException::withMessages([
                'email' => __('La invitación quedó guardada, pero el correo no se pudo enviar. Revisa la configuración de correo y usa Reenviar.'),
            ]);
        }

        return $invitation;
    }
}
