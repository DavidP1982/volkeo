<?php

declare(strict_types=1);

use App\Domain\Identity\Actions\InviteUser;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Identity\Models\UserInvitation;
use App\Domain\Identity\Notifications\UserInvitationNotification;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/*
| Alta de usuarios por invitación con enlace que vence (ACC-05).
*/

beforeEach(function (): void {
    Notification::fake();
    $this->tenant = Tenant::factory()->create(['name' => 'Constructora Acme']);
});

/**
 * Invita y devuelve el token en claro que viajó en el correo.
 */
function inviteAndGetToken(Tenant $tenant, string $email = 'nuevo@acme.mx'): string
{
    app(InviteUser::class)->handle($tenant, $email, 'Persona Nueva', DefaultRole::Resident);

    $token = null;
    Notification::assertSentTo(
        new AnonymousNotifiable,
        UserInvitationNotification::class,
        function (UserInvitationNotification $notification, array $channels, AnonymousNotifiable $notifiable) use (&$token): bool {
            $url = $notification->toMail($notifiable)->actionUrl;
            $token = basename(parse_url($url, PHP_URL_PATH));

            return true;
        },
    );

    return $token;
}

it('envía el correo de invitación y guarda solo el hash del token', function (): void {
    $token = inviteAndGetToken($this->tenant);

    $invitation = UserInvitation::sole();
    expect($invitation->token_hash)->toBe(hash('sha256', $token))
        ->and($invitation->token_hash)->not->toBe($token)
        ->and($invitation->tenant_id)->toBe($this->tenant->id);
});

it('muestra el formulario para aceptar una invitación vigente', function (): void {
    $token = inviteAndGetToken($this->tenant);

    $this->get("/invitacion/{$token}")->assertOk()->assertSee('Constructora Acme');
});

it('crea el usuario en el cliente correcto, inicia sesión y lo lleva al panel', function (): void {
    $token = inviteAndGetToken($this->tenant);

    $this->post("/invitacion/{$token}", [
        'password' => 'una-contraseña-larga',
        'password_confirmation' => 'una-contraseña-larga',
    ])->assertRedirect('/panel');

    $user = User::query()->where('email', 'nuevo@acme.mx')->sole();
    expect($user->tenant_id)->toBe($this->tenant->id)
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->hasTenantRole(DefaultRole::Resident))->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

it('no permite usar dos veces la misma invitación', function (): void {
    $token = inviteAndGetToken($this->tenant);
    $data = ['password' => 'una-contraseña-larga', 'password_confirmation' => 'una-contraseña-larga'];

    $this->post("/invitacion/{$token}", $data);
    auth()->logout();

    $this->post("/invitacion/{$token}", $data)->assertStatus(410);
    $this->get("/invitacion/{$token}")->assertStatus(410);
});

it('rechaza una invitación vencida', function (): void {
    $token = inviteAndGetToken($this->tenant);

    $this->travel(UserInvitation::VALID_HOURS + 1)->hours();

    $this->get("/invitacion/{$token}")->assertStatus(410);
});

it('rechaza un token inventado', function (): void {
    $this->get('/invitacion/'.str_repeat('a', 64))->assertStatus(410);
});

it('no invita un correo que ya tiene usuario', function (): void {
    User::factory()->create(['email' => 'existe@acme.mx']);

    app(InviteUser::class)->handle($this->tenant, 'existe@acme.mx', 'Duplicado', DefaultRole::Resident);
})->throws(ValidationException::class);

it('exige una contraseña de al menos 12 caracteres al aceptar', function (): void {
    $token = inviteAndGetToken($this->tenant);

    $this->post("/invitacion/{$token}", [
        'password' => 'corta',
        'password_confirmation' => 'corta',
    ])->assertSessionHasErrors('password');

    expect(User::query()->where('email', 'nuevo@acme.mx')->exists())->toBeFalse();
});
