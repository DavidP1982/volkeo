<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditEntry;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Tenants\Enums\TenantStatus;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

/*
| Registro en línea con confirmación de correo y alta guiada (COM-01).
*/

beforeEach(function (): void {
    Notification::fake();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function registration(array $overrides = []): array
{
    return array_merge([
        'company' => 'Constructora del Valle',
        'name' => 'Ana López',
        'email' => 'Ana@Valle.example',
        'password' => 'Contraseña-segura-2026',
        'password_confirmation' => 'Contraseña-segura-2026',
        'terms' => '1',
    ], $overrides);
}

it('muestra el formulario con las condiciones de la prueba', function (): void {
    $this->get('/registro')->assertOk()->assertSee('Crea tu cuenta')->assertSee('14 días')->assertSee('300 acarreos');
    $this->get('/login')->assertSee('Crea tu cuenta');
});

it('crea el cliente en prueba con su administrador y le pide confirmar el correo', function (): void {
    $this->travelTo('2026-12-08 12:00:00');

    $this->post('/registro', registration())->assertRedirect('/email/verify');

    $user = User::query()->where('email', 'ana@valle.example')->sole();
    $tenant = $user->tenant;

    expect($tenant)->not->toBeNull()
        ->and($tenant?->name)->toBe('Constructora del Valle')
        ->and($tenant?->status)->toBe(TenantStatus::Trial)
        ->and($tenant?->trial_ends_at?->toDateTimeString())->toBe('2026-12-22 12:00:00')
        ->and($user->hasTenantRole(DefaultRole::Admin))->toBeTrue()
        ->and($user->hasVerifiedEmail())->toBeFalse()
        ->and(AuditEntry::query()->where('event', 'tenant_registered')->where('tenant_id', $tenant?->id)->exists())->toBeTrue();

    $this->assertAuthenticatedAs($user);
    Notification::assertSentTo($user, VerifyEmail::class);

    // Sin confirmar el correo no entra al panel.
    $this->get('/panel')->assertRedirect('/email/verify');
    $this->get('/email/verify')->assertOk()->assertSee('ana@valle.example');

    // Con el enlace firmado confirma y pasa a activar 2FA (obligatorio para administradores).
    $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
    $this->get($link)->assertRedirect();
    expect($user->fresh()?->hasVerifiedEmail())->toBeTrue();
    $this->get('/panel')->assertRedirect('/cuenta/seguridad');
});

it('valida el registro', function (): void {
    User::factory()->create(['email' => 'ana@valle.example']);

    $this->post('/registro', registration())->assertSessionHasErrors(['email' => 'Ya hay una cuenta con ese correo. Inicia sesión o recupera tu contraseña.']);
    $this->post('/registro', registration(['email' => 'otra@valle.example', 'password' => 'corta', 'password_confirmation' => 'corta']))->assertSessionHasErrors('password');
    $this->post('/registro', registration(['email' => 'otra@valle.example', 'terms' => null]))->assertSessionHasErrors('terms');
    $this->post('/registro', registration(['email' => 'otra@valle.example', 'company' => '']))->assertSessionHasErrors('company');

    expect(Tenant::query()->count())->toBe(1);
    $this->assertGuest();
});

it('no deja registrarse a quien ya inició sesión', function (): void {
    $user = User::factory()->withRole(DefaultRole::Finance)->create();

    $this->actingAs($user)->get('/registro')->assertRedirect();
    $this->actingAs($user)->post('/registro', registration(['email' => 'nuevo@valle.example']))->assertRedirect();

    expect(User::query()->where('email', 'nuevo@valle.example')->exists())->toBeFalse();
});

it('guía al administrador con los primeros pasos hasta completarlos', function (): void {
    $admin = User::factory()->withRole(DefaultRole::Admin)->create([
        'two_factor_secret' => encrypt('SECRETO'),
        'two_factor_recovery_codes' => encrypt(json_encode(['codigo-1'])),
        'two_factor_confirmed_at' => now(),
    ]);

    $this->actingAs($admin)->get('/panel')
        ->assertOk()
        ->assertSee('Primeros pasos')
        ->assertSee('Da de alta tu primer sitio');

    inTenant($admin->tenant, fn () => Site::factory()->create());
    $this->actingAs($admin)->get('/panel')->assertSee('Primeros pasos');

    $finance = User::factory()->forTenant($admin->tenant)->withRole(DefaultRole::Finance)->create();
    $this->actingAs($finance)->get('/panel')->assertOk()->assertDontSee('Primeros pasos');
});
