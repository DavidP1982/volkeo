<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditEntry;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Identity\Models\UserInvitation;
use App\Domain\Identity\Notifications\UserInvitationNotification;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

/*
| Usuarios del cliente (ACC-05) y sitios asignados (ROL-03).
*/

beforeEach(function (): void {
    Notification::fake();

    $this->admin = User::factory()->withRole(DefaultRole::Admin)->create([
        'two_factor_secret' => encrypt('SECRETO'),
        'two_factor_recovery_codes' => encrypt(json_encode(['codigo-1'])),
        'two_factor_confirmed_at' => now(),
    ]);
    $this->tenant = $this->admin->tenant;

    [$this->north, $this->south] = inTenant($this->tenant, fn () => [
        Site::factory()->create(['name' => 'Banco Norte']),
        Site::factory()->create(['name' => 'Tiro Sur']),
    ]);
});

it('lista solo los usuarios del cliente y marca a quien no tiene sitios', function (): void {
    User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Resident)->create(['name' => 'Residente Sin Sitios']);
    User::factory()->forTenant(Tenant::factory()->create())->create(['name' => 'Persona De Otro Cliente']);

    $this->actingAs($this->admin)->get('/usuarios')
        ->assertOk()
        ->assertSee('Residente Sin Sitios')
        ->assertSee('Ninguno: no ve acarreos')
        ->assertDontSee('Persona De Otro Cliente');
});

it('invita con rol y sitios, y al aceptar el usuario queda con esos sitios', function (): void {
    $this->actingAs($this->admin)
        ->post('/usuarios/invitar', [
            'name' => 'Ana Residente',
            'email' => ' Ana@Ejemplo.MX ',
            'role' => 'resident',
            'site_ids' => [$this->north->id],
        ])
        ->assertRedirect('/usuarios');

    $invitation = UserInvitation::query()->sole();
    expect($invitation->email)->toBe('ana@ejemplo.mx')
        ->and($invitation->site_ids)->toBe([$this->north->id]);

    $token = null;
    Notification::assertSentTo(new AnonymousNotifiable, UserInvitationNotification::class,
        function (UserInvitationNotification $notification, array $channels, AnonymousNotifiable $notifiable) use (&$token): bool {
            $token = basename((string) parse_url($notification->toMail($notifiable)->actionUrl, PHP_URL_PATH));

            return true;
        });

    $this->app['auth']->forgetGuards();
    $this->post("/invitacion/{$token}", ['password' => 'una-contraseña-larga-1', 'password_confirmation' => 'una-contraseña-larga-1'])
        ->assertRedirect('/panel');

    $user = User::query()->where('email', 'ana@ejemplo.mx')->sole();
    expect(inTenant($this->tenant, fn () => $user->sites()->pluck('sites.id')->all()))->toBe([$this->north->id]);
});

it('no acepta sitios de otro cliente al invitar ni al editar', function (): void {
    $foreignSite = inTenant(Tenant::factory()->create(), fn () => Site::factory()->create());
    $member = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Resident)->create();

    $this->actingAs($this->admin)
        ->post('/usuarios/invitar', ['name' => 'X', 'email' => 'x@ejemplo.mx', 'role' => 'viewer', 'site_ids' => [$foreignSite->id]])
        ->assertSessionHasErrors('site_ids.0');

    $this->actingAs($this->admin)
        ->put("/usuarios/{$member->id}", ['roles' => ['resident'], 'site_ids' => [$foreignSite->id]])
        ->assertSessionHasErrors('site_ids.0');

    expect(UserInvitation::query()->count())->toBe(0);
});

it('cambia roles y sitios, y lo deja en la bitácora', function (): void {
    $member = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Viewer)->create();

    $this->actingAs($this->admin)
        ->put("/usuarios/{$member->id}", ['roles' => ['resident', 'viewer'], 'site_ids' => [$this->north->id, $this->south->id]])
        ->assertRedirect('/usuarios');

    expect($member->hasTenantRole(DefaultRole::Resident))->toBeTrue()
        ->and(inTenant($this->tenant, fn () => $member->sites()->count()))->toBe(2)
        ->and(AuditEntry::query()->where('event', 'user_access_updated')->exists())->toBeTrue();

    $this->actingAs($this->admin)
        ->put("/usuarios/{$member->id}", ['roles' => ['viewer'], 'site_ids' => []])
        ->assertRedirect('/usuarios');

    expect($member->hasTenantRole(DefaultRole::Resident))->toBeFalse()
        ->and(inTenant($this->tenant, fn () => $member->sites()->count()))->toBe(0);
});

it('no deja al cliente sin administrador', function (): void {
    $this->actingAs($this->admin)
        ->put("/usuarios/{$this->admin->id}", ['roles' => ['viewer']])
        ->assertSessionHasErrors('roles');

    expect($this->admin->hasTenantRole(DefaultRole::Admin))->toBeTrue();
});

it('da 404 con usuarios e invitaciones de otro cliente', function (): void {
    $otherTenant = Tenant::factory()->create();
    $foreign = User::factory()->forTenant($otherTenant)->withRole(DefaultRole::Resident)->create();
    $invitation = new UserInvitation(['email' => 'otro@ejemplo.mx', 'name' => 'Otro', 'role' => DefaultRole::Viewer, 'expires_at' => now()->addDay()]);
    $invitation->tenant_id = $otherTenant->id;
    $invitation->token_hash = UserInvitation::hashToken('token-ajeno');
    $invitation->save();

    $this->actingAs($this->admin)->get("/usuarios/{$foreign->id}/editar")->assertNotFound();
    $this->actingAs($this->admin)->put("/usuarios/{$foreign->id}", ['roles' => ['admin']])->assertNotFound();
    $this->actingAs($this->admin)->post("/usuarios/invitaciones/{$invitation->id}/cancelar")->assertNotFound();
    $this->actingAs($this->admin)->post("/usuarios/invitaciones/{$invitation->id}/reenviar")->assertNotFound();

    expect($foreign->hasTenantRole(DefaultRole::Admin))->toBeFalse()
        ->and($invitation->fresh())->not->toBeNull();
});

it('reenvía y cancela invitaciones pendientes', function (): void {
    $this->actingAs($this->admin)
        ->post('/usuarios/invitar', ['name' => 'Luis', 'email' => 'luis@ejemplo.mx', 'role' => 'checker', 'site_ids' => [$this->south->id]]);
    $first = UserInvitation::query()->sole();

    $this->actingAs($this->admin)->post("/usuarios/invitaciones/{$first->id}/reenviar")->assertRedirect('/usuarios');
    $second = UserInvitation::query()->sole();

    expect($second->id)->not->toBe($first->id)
        ->and($second->site_ids)->toBe([$this->south->id]);

    $this->actingAs($this->admin)->post("/usuarios/invitaciones/{$second->id}/cancelar")->assertRedirect('/usuarios');

    expect(UserInvitation::query()->count())->toBe(0)
        ->and(AuditEntry::query()->where('event', 'invitation_cancelled')->exists())->toBeTrue();
});

it('solo el administrador administra usuarios', function (): void {
    $manager = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::OperationsManager)->create();

    $this->actingAs($manager)->get('/usuarios')->assertForbidden();
    $this->actingAs($manager)->get('/usuarios/invitar')->assertForbidden();
    $this->actingAs($manager)
        ->post('/usuarios/invitar', ['name' => 'X', 'email' => 'x@ejemplo.mx', 'role' => 'admin'])
        ->assertForbidden();
    $this->actingAs($manager)->put("/usuarios/{$manager->id}", ['roles' => ['admin']])->assertForbidden();

    expect($manager->hasTenantRole(DefaultRole::Admin))->toBeFalse();
});

it('limita a residente y consulta a los acarreos de sus sitios', function (): void {
    [$northHaul, $southHaul] = inTenant($this->tenant, fn () => [
        Haul::factory()->create(['site_id' => $this->north->id]),
        Haul::factory()->create(['site_id' => $this->south->id]),
    ]);
    $resident = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Resident)->create();
    $viewer = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Viewer)->create();
    $manager = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::OperationsManager)->create();
    assignSites($resident, $this->north);

    $this->actingAs($resident)->get('/acarreos')
        ->assertOk()
        ->assertSeeInOrder(['1', 'viajes'])
        ->assertSee('Banco Norte')
        ->assertDontSee('Tiro Sur');
    $this->actingAs($resident)->get("/acarreos/{$northHaul->id}")->assertOk();
    $this->actingAs($resident)->get("/acarreos/{$southHaul->id}")->assertForbidden();
    $this->actingAs($resident)->post("/acarreos/{$southHaul->id}/validar")->assertForbidden();

    // Sin sitios asignados no ve nada; el gerente ve todo sin asignación.
    $this->actingAs($viewer)->get('/acarreos')->assertOk()->assertSeeInOrder(['0', 'viajes']);
    $this->actingAs($viewer)->get("/acarreos/{$northHaul->id}")->assertForbidden();
    $this->actingAs($manager)->get('/acarreos')->assertOk()->assertSeeInOrder(['2', 'viajes']);
});
