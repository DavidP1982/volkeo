<?php

declare(strict_types=1);

use App\Domain\Catalogs\Enums\MaterialUnit;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;

/*
| Materiales (CAT-05).
*/

beforeEach(function (): void {
    $this->manager = User::factory()->withRole(DefaultRole::OperationsManager)->create();
    $this->tenant = $this->manager->tenant;
});

it('crea un material con unidad y densidad decimal', function (): void {
    $this->actingAs($this->manager)
        ->post('/catalogos/materiales', ['name' => 'Tepetate', 'unit' => 'm3', 'density' => '1.65', 'is_active' => '1'])
        ->assertRedirect('/catalogos/materiales');

    $material = inTenant($this->tenant, fn () => Material::query()->sole());

    expect($material->unit)->toBe(MaterialUnit::CubicMeters)
        ->and($material->density)->toBe('1.650');
});

it('valida unidad y densidad', function (): void {
    $this->actingAs($this->manager)
        ->post('/catalogos/materiales', ['name' => 'Grava', 'unit' => 'kg', 'density' => '-1'])
        ->assertSessionHasErrors(['unit', 'density']);
});

it('deja ver los materiales al checador sin poder crearlos', function (): void {
    $checker = User::factory()->forTenant($this->tenant)->withRole(DefaultRole::Checker)->create();

    $this->actingAs($checker)->get('/catalogos/materiales')->assertOk();
    $this->actingAs($checker)
        ->post('/catalogos/materiales', ['name' => 'Arena', 'unit' => 'm3'])
        ->assertForbidden();
});

it('responde 404 al editar un material de otro cliente', function (): void {
    $foreign = inTenant(Tenant::factory()->create(), fn () => Material::factory()->create());

    $this->actingAs($this->manager)->get("/catalogos/materiales/{$foreign->id}/editar")->assertNotFound();
    $this->actingAs($this->manager)
        ->put("/catalogos/materiales/{$foreign->id}", ['name' => 'X', 'unit' => 'm3'])
        ->assertNotFound();
});
