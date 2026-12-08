<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Domain\Identity\Listeners\NotifyUserOfLockout;
use App\Http\Responses\PasswordResetLinkFailedResponse;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;

/**
 * Configura Fortify: pantallas, acciones y límites de intentos (ACC-01 a ACC-03).
 */
class FortifyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        Fortify::loginView(fn () => view('auth.login'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));
        Fortify::verifyEmailView(fn () => view('auth.verify-email'));

        // Correo de confirmación en español (COM-01).
        VerifyEmail::toMailUsing(fn (object $notifiable, string $url): MailMessage => (new MailMessage)
            ->subject('Confirma tu correo en Volkeo')
            ->greeting('¡Bienvenido a Volkeo!')
            ->line('Confirma tu correo para empezar tu prueba gratuita.')
            ->action('Confirmar mi correo', $url)
            ->line('El enlace vence en 60 minutos. Si no creaste una cuenta, ignora este correo.'));

        // No revelar si un correo tiene cuenta al pedir recuperar contraseña.
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, PasswordResetLinkFailedResponse::class);

        $this->configureRateLimiting();

        Event::listen(Lockout::class, NotifyUserOfLockout::class);
    }

    /**
     * Límite de intentos del código 2FA. El de inicio de sesión lo aplica Fortify
     * (5 intentos fallidos por correo + IP); ver config/fortify.php.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request): Limit {
            return Limit::perMinute(5)->by((string) $request->session()->get('login.id'));
        });
    }
}
