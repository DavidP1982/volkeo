<?php

declare(strict_types=1);

use App\Domain\Identity\Authorization\DefaultRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

/*
| Verificación en dos pasos (ACC-02).
*/

it('obliga a un usuario de plataforma a activar 2FA antes de usar el panel', function (): void {
    $master = User::factory()->platform()->create();

    $this->actingAs($master)
        ->get('/panel')
        ->assertRedirect(route('security.show'));
});

it('deja entrar al panel a un usuario de plataforma con 2FA activo', function (): void {
    $master = User::factory()->platform()->create([
        'two_factor_secret' => encrypt('SECRETO'),
        'two_factor_recovery_codes' => encrypt(json_encode(['codigo-1'])),
        'two_factor_confirmed_at' => now(),
    ]);

    $this->actingAs($master)->get('/panel')->assertRedirect(route('platform.tenants.index'));
    $this->actingAs($master)->get(route('platform.tenants.index'))->assertOk();
});

it('no exige 2FA a un usuario de cliente sin rol de administrador', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/panel')->assertOk();
});

it('pide el código de 2FA al iniciar sesión si el usuario lo tiene activo', function (): void {
    User::factory()->create([
        'email' => 'admin@acme.mx',
        'password' => Hash::make('una-contraseña-larga'),
        'two_factor_secret' => encrypt('SECRETO'),
        'two_factor_recovery_codes' => encrypt(json_encode(['codigo-1'])),
        'two_factor_confirmed_at' => now(),
    ]);

    $this->post('/login', ['email' => 'admin@acme.mx', 'password' => 'una-contraseña-larga'])
        ->assertRedirect('/two-factor-challenge');

    $this->assertGuest();
});

it('completa el inicio de sesión con un código válido de la app', function (): void {
    $provider = app(TwoFactorAuthenticationProvider::class);
    $secret = $provider->generateSecretKey();

    $user = User::factory()->create([
        'email' => 'admin@acme.mx',
        'password' => Hash::make('una-contraseña-larga'),
        'two_factor_secret' => encrypt($secret),
        'two_factor_recovery_codes' => encrypt(json_encode(['codigo-1'])),
        'two_factor_confirmed_at' => now(),
    ]);

    $this->post('/login', ['email' => 'admin@acme.mx', 'password' => 'una-contraseña-larga']);

    $code = app(PragmaRX\Google2FA\Google2FA::class)->getCurrentOtp($secret);

    $this->post('/two-factor-challenge', ['code' => $code])->assertRedirect('/panel');

    $this->assertAuthenticatedAs($user);
});

it('obliga al administrador de un cliente a activar 2FA', function (): void {
    $admin = User::factory()->withRole(DefaultRole::Admin)->create();

    $this->actingAs($admin)
        ->get('/panel')
        ->assertRedirect(route('security.show'));
});

it('muestra la página para activar 2FA', function (): void {
    $user = User::factory()->platform()->create();

    $this->actingAs($user)
        ->get(route('security.show'))
        ->assertOk()
        ->assertSee('Verificación en dos pasos');
});
