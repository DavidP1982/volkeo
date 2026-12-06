<?php

declare(strict_types=1);

use App\Domain\Catalogs\Models\HaulRoute;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;

/*
| Rutas origen-destino (CAT-07).
*/

beforeEach(function (): void {
    $this->manager = User::factory()->withRole(DefaultRole::OperationsManager)->create();
    $this->tenant = $this->manager->tenant;
    [$this->bank, $this->site] = inTenant($this->tenant, fn () => Site::factory()->count(2)->create()->all());
});

it('crea una ruta entre dos sitios del cliente', function (): void {
    $this->actingAs($this->manager)
        ->post('/catalogos/rutas', [
            'origin_site_id' => $this->bank->id,
            'destination_site_id' => $this->site->id,
            'distance_km' => '18.4',
            'is_active' => '1',
        ])
        ->assertRedirect('/catalogos/rutas');

    $route = inTenant($this->tenant, fn () => HaulRoute::query()->sole());

    expect($route->distance_km)->toBe('18.40')
        ->and($route->origin_site_id)->toBe($this->bank->id);

    $this->actingAs($this->manager)->get('/catalogos/rutas')->assertOk()->assertSee($this->bank->name);
});

it('rechaza origen igual al destino y rutas repetidas', function (): void {
    $this->actingAs($this->manager)
        ->post('/catalogos/rutas', ['origin_site_id' => $this->bank->id, 'destination_site_id' => $this->bank->id])
        ->assertSessionHasErrors('destination_site_id');

    inTenant($this->tenant, fn () => HaulRoute::factory()->create([
        'origin_site_id' => $this->bank->id,
        'destination_site_id' => $this->site->id,
    ]));

    $this->actingAs($this->manager)
        ->post('/catalogos/rutas', ['origin_site_id' => $this->bank->id, 'destination_site_id' => $this->site->id])
        ->assertSessionHasErrors('destination_site_id');
});

it('no acepta sitios de otro cliente', function (): void {
    $foreign = inTenant(Tenant::factory()->create(), fn () => Site::factory()->create());

    $this->actingAs($this->manager)
        ->post('/catalogos/rutas', ['origin_site_id' => $this->bank->id, 'destination_site_id' => $foreign->id])
        ->assertSessionHasErrors('destination_site_id');

    expect(inTenant($this->tenant, fn () => HaulRoute::query()->count()))->toBe(0);
});

it('responde 404 al editar una ruta de otro cliente', function (): void {
    $foreign = inTenant(Tenant::factory()->create(), fn () => HaulRoute::factory()->create());

    $this->actingAs($this->manager)->get("/catalogos/rutas/{$foreign->id}/editar")->assertNotFound();
});
