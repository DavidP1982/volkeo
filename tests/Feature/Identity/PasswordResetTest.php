<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

/*
| Recuperación de contraseña por correo (ACC-01) y reglas de contraseña (SEG-01).
*/

it('envía el enlace para recuperar la contraseña', function (): void {
    Notification::fake();
    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();

    Notification::assertSentTo($user, ResetPassword::class);
});

it('no revela si un correo existe', function (): void {
    Notification::fake();

    $this->post('/forgot-password', ['email' => 'nadie@ejemplo.mx'])
        ->assertSessionHas('status');

    Notification::assertNothingSent();
});

it('cambia la contraseña con un enlace válido', function (): void {
    Notification::fake();
    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
        $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'otra-contraseña-segura',
            'password_confirmation' => 'otra-contraseña-segura',
        ])->assertSessionHasNoErrors();

        return Hash::check('otra-contraseña-segura', $user->fresh()->password);
    });
});

it('rechaza contraseñas de menos de 12 caracteres', function (): void {
    Notification::fake();
    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
        $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'corta123',
            'password_confirmation' => 'corta123',
        ])->assertSessionHasErrors('password');

        return true;
    });
});
