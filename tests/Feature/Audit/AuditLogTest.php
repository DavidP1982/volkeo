<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditEntry;
use App\Domain\Identity\Actions\InviteUser;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

/*
| Bitácora de auditoría (AUD-01, SEG-10).
*/

beforeEach(function (): void {
    Notification::fake();
    $this->user = User::factory()->create([
        'email' => 'residente@acme.mx',
        'password' => Hash::make('una-contraseña-larga'),
    ]);
});

it('registra el inicio de sesión con cliente e IP', function (): void {
    $this->post('/login', ['email' => 'residente@acme.mx', 'password' => 'una-contraseña-larga']);

    $entry = AuditEntry::query()->where('event', 'login')->sole();

    expect($entry->causer_id)->toBe($this->user->id)
        ->and($entry->tenant_id)->toBe($this->user->tenant_id)
        ->and($entry->ip_address)->toBe('127.0.0.1');
});

it('registra un intento fallido sin guardar la contraseña', function (): void {
    $this->post('/login', ['email' => 'residente@acme.mx', 'password' => 'contraseña-equivocada']);

    $entry = AuditEntry::query()->where('event', 'login_failed')->sole();

    expect($entry->tenant_id)->toBe($this->user->tenant_id)
        ->and($entry->properties->get('email'))->toBe('residente@acme.mx')
        ->and(json_encode($entry->properties))->not->toContain('contraseña-equivocada');
});

it('registra el bloqueo por intentos fallidos', function (): void {
    foreach (range(1, 6) as $attempt) {
        $this->post('/login', ['email' => 'residente@acme.mx', 'password' => 'incorrecta']);
    }

    expect(AuditEntry::query()->where('event', 'lockout')->exists())->toBeTrue();
});

it('registra invitaciones y asignación de roles', function (): void {
    $admin = User::factory()->withRole(DefaultRole::Admin)->create();

    app(InviteUser::class)->handle($admin->tenant, 'nuevo@acme.mx', 'Nuevo', DefaultRole::Checker, $admin);

    expect(AuditEntry::query()->where('event', 'invitation_sent')->where('tenant_id', $admin->tenant_id)->exists())->toBeTrue()
        ->and(AuditEntry::query()->where('event', 'role_assigned')->where('subject_id', $admin->id)->exists())->toBeTrue();
});

it('no permite modificar ni borrar la bitácora', function (): void {
    $this->post('/login', ['email' => 'residente@acme.mx', 'password' => 'una-contraseña-larga']);
    $entry = AuditEntry::query()->firstOrFail();

    expect(fn () => $entry->update(['description' => 'alterado']))->toThrow(LogicException::class)
        ->and(fn () => $entry->delete())->toThrow(LogicException::class);
});

it('muestra al administrador solo la bitácora de su cliente', function (): void {
    $admin = User::factory()->withRole(DefaultRole::Admin)->create([
        'two_factor_secret' => encrypt('SECRETO'),
        'two_factor_recovery_codes' => encrypt(json_encode(['codigo-1'])),
        'two_factor_confirmed_at' => now(),
    ]);
    $otherTenantUser = User::factory()->forTenant(Tenant::factory()->create())->create(['name' => 'Persona De Otro Cliente']);
    app(AuditLogger::class)->record('login', 'Evento de otro cliente', $otherTenantUser);
    app(AuditLogger::class)->record('login', 'Evento propio', $admin);
    $this->actingAs($admin)
        ->get('/panel/bitacora')
        ->assertOk()
        ->assertSee('Evento propio')
        ->assertDontSee('Evento de otro cliente')
        ->assertDontSee('Persona De Otro Cliente');
});

it('niega la bitácora a quien no tiene el permiso', function (): void {
    $resident = User::factory()->withRole(DefaultRole::Resident)->create();

    $this->actingAs($resident)->get('/panel/bitacora')->assertForbidden();
});
