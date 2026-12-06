<?php

declare(strict_types=1);

namespace App\Domain\Identity\Listeners;

use App\Domain\Identity\Notifications\AccountLockedNotification;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Avisa por correo al dueño de la cuenta cuando el inicio de sesión se bloquea (ACC-03).
 *
 * Envía como máximo un aviso por cuenta cada 15 minutos para no inundar su correo.
 */
final class NotifyUserOfLockout
{
    public function handle(Lockout $event): void
    {
        $email = Str::lower((string) $event->request->input('email'));

        if ($email === '') {
            return;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            return;
        }

        if (! Cache::add('lockout-notified:'.$user->id, true, now()->addMinutes(15))) {
            return;
        }

        $user->notify(new AccountLockedNotification((string) $event->request->ip()));
    }
}
