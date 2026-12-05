<?php

declare(strict_types=1);

use App\Domain\Identity\Notifications\AccountLockedNotification;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

/*
| Inicio de sesión (ACC-01) y bloqueo por intentos fallidos (ACC-03).
*/

beforeEach(function (): void {
    $this->user = User::factory()->create([
        'email' => 'residente@acme.mx',
        'password' => Hash::make('una-contraseña-larga'),
    ]);
});

it('muestra la pantalla de inicio de sesión', function (): void {
    $this->get('/login')->assertOk()->assertSee('Iniciar sesión');
});

it('inicia sesión con correo y contraseña correctos y lleva al panel', function (): void {
    $this->post('/login', ['email' => 'residente@acme.mx', 'password' => 'una-contraseña-larga'])
        ->assertRedirect('/panel');

    $this->assertAuthenticatedAs($this->user);
});

it('acepta el correo con mayúsculas', function (): void {
    $this->post('/login', ['email' => 'Residente@ACME.mx', 'password' => 'una-contraseña-larga'])
        ->assertRedirect('/panel');
});

it('rechaza una contraseña incorrecta con un mensaje en español', function (): void {
    $this->from('/login')
        ->post('/login', ['email' => 'residente@acme.mx', 'password' => 'incorrecta'])
        ->assertRedirect('/login')
        ->assertSessionHasErrors(['email' => 'El correo o la contraseña no son correctos.']);

    $this->assertGuest();
});

it('bloquea tras 5 intentos fallidos y avisa por correo al usuario', function (): void {
    Notification::fake();

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', ['email' => 'residente@acme.mx', 'password' => 'incorrecta']);
    }

    $this->post('/login', ['email' => 'residente@acme.mx', 'password' => 'una-contraseña-larga'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    Notification::assertSentTo($this->user, AccountLockedNotification::class);
});

it('envía un solo aviso de bloqueo aunque sigan los intentos', function (): void {
    Notification::fake();

    foreach (range(1, 8) as $attempt) {
        $this->post('/login', ['email' => 'residente@acme.mx', 'password' => 'incorrecta']);
    }

    Notification::assertSentToTimes($this->user, AccountLockedNotification::class, 1);
});

it('cierra la sesión', function (): void {
    $this->actingAs($this->user)->post('/logout')->assertRedirect('/');

    $this->assertGuest();
});

it('no deja ver el panel sin sesión', function (): void {
    $this->get('/panel')->assertRedirect('/login');
});

it('guarda las contraseñas con Argon2id', function (): void {
    expect(password_get_info($this->user->getAuthPassword())['algoName'])->toBe('argon2id');
});
