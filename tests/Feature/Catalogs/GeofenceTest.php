<?php

declare(strict_types=1);

use App\Domain\Catalogs\Models\Site;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Models\User;

/*
| Geocerca de sitios dibujada en mapa (CAT-02).
*/

beforeEach(function (): void {
    $this->manager = User::factory()->withRole(DefaultRole::OperationsManager)->create();
    $this->tenant = $this->manager->tenant;
});

it('guarda la geocerca dibujada en el mapa', function (): void {
    $this->actingAs($this->manager)
        ->post('/catalogos/sitios', [
            'type' => 'bank',
            'name' => 'Banco La Loma',
            'geofence' => '[[20.6712345678,-103.35],[20.68,-103.35],[20.68,-103.34]]',
        ])
        ->assertSessionHasNoErrors();

    $site = inTenant($this->tenant, fn () => Site::query()->sole());

    expect($site->geofence)->toBe([[20.671235, -103.35], [20.68, -103.35], [20.68, -103.34]])
        ->and($site->containsPoint(20.678, -103.345))->toBeTrue()
        ->and($site->containsPoint(19.0, -103.345))->toBeFalse();
});

it('permite quitar la geocerca', function (): void {
    $site = inTenant($this->tenant, fn () => Site::factory()->create(['geofence' => [[1, 1], [1, 2], [2, 2]]]));

    $this->actingAs($this->manager)
        ->put("/catalogos/sitios/{$site->id}", ['type' => $site->type->value, 'name' => $site->name, 'geofence' => ''])
        ->assertSessionHasNoErrors();

    expect(inTenant($this->tenant, fn () => $site->fresh()?->geofence))->toBeNull();
});

it('rechaza geocercas mal formadas', function (string $geofence, string $errorKey): void {
    $this->actingAs($this->manager)
        ->post('/catalogos/sitios', ['type' => 'bank', 'name' => 'X', 'geofence' => $geofence])
        ->assertSessionHasErrors($errorKey);
})->with([
    'JSON roto' => ['[[20,-103],', 'geofence'],
    'menos de 3 puntos' => ['[[20,-103],[21,-103]]', 'geofence'],
    'latitud imposible' => ['[[95,-103],[21,-103],[21,-102]]', 'geofence.0.0'],
    'punto sin longitud' => ['[[20],[21,-103],[21,-102]]', 'geofence.0'],
]);
