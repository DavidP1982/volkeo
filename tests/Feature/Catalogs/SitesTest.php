<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditEntry;
use App\Domain\Catalogs\Enums\SiteType;
use App\Domain\Catalogs\Models\Face;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;

/*
| Sitios y frentes (CAT-01): permisos, aislamiento por cliente y validación.
*/

beforeEach(function (): void {
    $this->manager = User::factory()->withRole(DefaultRole::OperationsManager)->create();
    $this->tenant = $this->manager->tenant;
});

it('permite al gerente de operaciones crear un sitio de su cliente', function (): void {
    $this->actingAs($this->manager)
        ->post('/catalogos/sitios', [
            'type' => SiteType::Bank->value,
            'name' => 'Banco La Loma',
            'postal_code' => '45200',
            'city' => 'Zapopan',
            'is_active' => '1',
        ])
        ->assertRedirect();

    $site = inTenant($this->tenant, fn () => Site::query()->sole());

    expect($site->tenant_id)->toBe($this->tenant->id)
        ->and($site->type)->toBe(SiteType::Bank)
        ->and($site->is_active)->toBeTrue()
        ->and(AuditEntry::query()->where('event', 'site_created')->where('tenant_id', $this->tenant->id)->exists())->toBeTrue();
});

it('muestra la lista solo con los sitios del cliente', function (): void {
    inTenant($this->tenant, fn () => Site::factory()->create(['name' => 'Obra Centro']));
    inTenant(Tenant::factory()->create(), fn () => Site::factory()->create(['name' => 'Mina Ajena']));

    $this->actingAs($this->manager)
        ->get('/catalogos/sitios')
        ->assertOk()
        ->assertSee('Obra Centro')
        ->assertDontSee('Mina Ajena');
});

it('responde 404 al abrir o editar un sitio de otro cliente', function (): void {
    $foreign = inTenant(Tenant::factory()->create(), fn () => Site::factory()->create());

    $this->actingAs($this->manager)->get("/catalogos/sitios/{$foreign->id}/editar")->assertNotFound();
    $this->actingAs($this->manager)
        ->put("/catalogos/sitios/{$foreign->id}", ['type' => 'mine', 'name' => 'Robado'])
        ->assertNotFound();

    expect(inTenant($foreign->tenant, fn () => $foreign->fresh()?->name))->not->toBe('Robado');
});

it('rechaza un nombre repetido en el mismo cliente pero lo permite en otro', function (): void {
    inTenant($this->tenant, fn () => Site::factory()->create(['name' => 'Tiro Norte']));
    inTenant(Tenant::factory()->create(), fn () => Site::factory()->create(['name' => 'Tiro Sur']));

    $this->actingAs($this->manager)
        ->post('/catalogos/sitios', ['type' => 'dump', 'name' => 'Tiro Norte'])
        ->assertSessionHasErrors('name');

    $this->actingAs($this->manager)
        ->post('/catalogos/sitios', ['type' => 'dump', 'name' => 'Tiro Sur'])
        ->assertSessionHasNoErrors();
});

it('valida tipo y código postal', function (): void {
    $this->actingAs($this->manager)
        ->post('/catalogos/sitios', ['type' => 'volcan', 'name' => 'X', 'postal_code' => '12'])
        ->assertSessionHasErrors(['type', 'postal_code']);
});

it('desactiva un sitio en lugar de borrarlo', function (): void {
    $site = inTenant($this->tenant, fn () => Site::factory()->create());

    $this->actingAs($this->manager)
        ->put("/catalogos/sitios/{$site->id}", ['type' => $site->type->value, 'name' => $site->name])
        ->assertRedirect('/catalogos/sitios');

    expect(inTenant($this->tenant, fn () => $site->fresh()?->is_active))->toBeFalse();
});

it('deja ver pero no editar al residente', function (): void {
    $resident = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Resident)->create();
    $site = inTenant($this->tenant, fn () => Site::factory()->create());

    $this->actingAs($resident)->get('/catalogos/sitios')->assertOk()->assertDontSee('Nuevo sitio');
    $this->actingAs($resident)->get("/catalogos/sitios/{$site->id}/editar")->assertOk()->assertDontSee('Guardar');
    $this->actingAs($resident)->get('/catalogos/sitios/nuevo')->assertForbidden();
    $this->actingAs($resident)->post('/catalogos/sitios', ['type' => 'mine', 'name' => 'Nueva'])->assertForbidden();
    $this->actingAs($resident)->put("/catalogos/sitios/{$site->id}", ['type' => 'mine', 'name' => 'Cambio'])->assertForbidden();
});

it('niega los sitios al checador', function (): void {
    $checker = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Checker)->create();

    $this->actingAs($checker)->get('/catalogos/sitios')->assertForbidden();
});

it('agrega y desactiva frentes de un sitio', function (): void {
    $site = inTenant($this->tenant, fn () => Site::factory()->create());

    $this->actingAs($this->manager)
        ->post("/catalogos/sitios/{$site->id}/frentes", ['face_name' => 'Tajo norte', 'is_active' => '1'])
        ->assertRedirect("/catalogos/sitios/{$site->id}/editar");

    $face = inTenant($this->tenant, fn () => Face::query()->sole());
    expect($face->site_id)->toBe($site->id)->and($face->tenant_id)->toBe($this->tenant->id);

    $this->actingAs($this->manager)
        ->put("/catalogos/frentes/{$face->id}", ['face_name' => 'Tajo norte'])
        ->assertRedirect();

    expect(inTenant($this->tenant, fn () => $face->fresh()?->is_active))->toBeFalse();

    $this->actingAs($this->manager)
        ->post("/catalogos/sitios/{$site->id}/frentes", ['face_name' => 'Tajo norte'])
        ->assertSessionHasErrors('face_name');
});

it('responde 404 al tocar frentes de otro cliente', function (): void {
    $foreignFace = inTenant(Tenant::factory()->create(), function () {
        $site = Site::factory()->create();
        $face = new Face(['name' => 'Ajeno']);
        $face->site()->associate($site)->save();

        return $face;
    });

    $this->actingAs($this->manager)
        ->put("/catalogos/frentes/{$foreignFace->id}", ['face_name' => 'Mío'])
        ->assertNotFound();
    $this->actingAs($this->manager)
        ->post("/catalogos/sitios/{$foreignFace->site_id}/frentes", ['face_name' => 'Mío'])
        ->assertNotFound();
});
