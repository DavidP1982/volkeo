<?php

declare(strict_types=1);

namespace App\Domain\Audit\Listeners;

use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Str;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;

/**
 * Escribe en la bitácora los eventos de acceso y seguridad (AUD-01, SEG-10).
 *
 * Nunca guarda contraseñas, códigos 2FA ni tokens: solo quién, qué, cuándo y desde dónde.
 */
final class RecordSecurityEvents
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return array<class-string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'onLogin',
            Failed::class => 'onFailed',
            Logout::class => 'onLogout',
            Lockout::class => 'onLockout',
            PasswordReset::class => 'onPasswordReset',
            TwoFactorAuthenticationConfirmed::class => 'onTwoFactorConfirmed',
            TwoFactorAuthenticationDisabled::class => 'onTwoFactorDisabled',
            TwoFactorAuthenticationFailed::class => 'onTwoFactorFailed',
            RecoveryCodesGenerated::class => 'onRecoveryCodesGenerated',
        ];
    }

    public function onLogin(Login $event): void
    {
        $this->audit->record('login', 'Inició sesión', $this->user($event->user));
    }

    public function onFailed(Failed $event): void
    {
        $user = $this->user($event->user);

        $this->audit->record(
            'login_failed',
            'Intento de inicio de sesión fallido',
            causer: null,
            subject: $user,
            properties: ['email' => Str::lower((string) ($event->credentials['email'] ?? ''))],
            tenantId: $user?->tenant_id,
        );
    }

    public function onLogout(Logout $event): void
    {
        $this->audit->record('logout', 'Cerró sesión', $this->user($event->user));
    }

    public function onLockout(Lockout $event): void
    {
        $this->audit->record(
            'lockout',
            'Acceso bloqueado por intentos fallidos',
            properties: ['email' => Str::lower((string) $event->request->input('email'))],
        );
    }

    public function onPasswordReset(PasswordReset $event): void
    {
        $this->audit->record('password_reset', 'Cambió su contraseña con el enlace de recuperación', $this->user($event->user));
    }

    public function onTwoFactorConfirmed(TwoFactorAuthenticationConfirmed $event): void
    {
        $this->audit->record('two_factor_enabled', 'Activó la verificación en dos pasos', $this->user($event->user));
    }

    public function onTwoFactorDisabled(TwoFactorAuthenticationDisabled $event): void
    {
        $this->audit->record('two_factor_disabled', 'Desactivó la verificación en dos pasos', $this->user($event->user));
    }

    public function onTwoFactorFailed(TwoFactorAuthenticationFailed $event): void
    {
        $user = $this->user($event->user);

        $this->audit->record('two_factor_failed', 'Código de verificación en dos pasos incorrecto', subject: $user, tenantId: $user?->tenant_id);
    }

    public function onRecoveryCodesGenerated(RecoveryCodesGenerated $event): void
    {
        $this->audit->record('recovery_codes_generated', 'Generó códigos de recuperación nuevos', $this->user($event->user));
    }

    private function user(mixed $user): ?User
    {
        return $user instanceof User ? $user : null;
    }
}
