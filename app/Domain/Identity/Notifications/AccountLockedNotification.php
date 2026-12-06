<?php

declare(strict_types=1);

namespace App\Domain\Identity\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso al usuario de que su cuenta se bloqueó por intentos fallidos (ACC-03).
 *
 * Le permite reaccionar si no fue él quien intentó entrar.
 */
final class AccountLockedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly string $ipAddress) {}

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
            ->subject(__('Bloqueamos temporalmente el acceso a tu cuenta'))
            ->line(__('Detectamos varios intentos fallidos de inicio de sesión en tu cuenta de Volkeo desde la dirección :ip.', [
                'ip' => $this->ipAddress,
            ]))
            ->line(__('Por seguridad, el acceso quedó bloqueado unos minutos.'))
            ->line(__('Si no fuiste tú, cambia tu contraseña y avisa al administrador de tu empresa.'))
            ->action(__('Cambiar mi contraseña'), route('password.request'));
    }
}
