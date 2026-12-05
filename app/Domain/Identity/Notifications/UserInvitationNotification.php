<?php

declare(strict_types=1);

namespace App\Domain\Identity\Notifications;

use App\Domain\Identity\Models\UserInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Correo con el enlace para aceptar una invitación (ACC-05).
 */
final class UserInvitationNotification extends Notification
{
    use Queueable;

    /**
     * @param  string  $token  Token en claro. Solo viaja en este correo; en la base se guarda su hash.
     */
    public function __construct(
        public readonly UserInvitation $invitation,
        private readonly string $token,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Te invitaron a Volkeo'))
            ->greeting(__('Hola, :name', ['name' => $this->invitation->name]))
            ->line(__(':tenant te invitó a usar Volkeo para el control de acarreos.', [
                'tenant' => $this->invitation->tenant->name,
            ]))
            ->action(__('Crear mi usuario'), route('invitations.show', $this->token))
            ->line(__('El enlace vence en :hours horas.', ['hours' => UserInvitation::VALID_HOURS]))
            ->line(__('Si no esperabas esta invitación, ignora este correo.'));
    }
}
