<?php

declare(strict_types=1);

use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Route;

/*
| El middleware IdentifyTenant fija el cliente activo en el panel web (SEG-03).
*/

beforeEach(function (): void {
    Route::middleware('web')->get('/_prueba/cliente-activo', fn () => response()->json([
        'tenant_id' => app(TenantContext::class)->id(),
    ]));
});

it('fija como cliente activo el cliente del usuario', function (): void {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->forTenant($tenant)->create();

    $this->actingAs($user)
        ->getJson('/_prueba/cliente-activo')
        ->assertOk()
        ->assertJson(['tenant_id' => $tenant->id]);
});

it('deja sin cliente activo a un usuario de plataforma', function (): void {
    $master = User::factory()->platform()->create();

    $this->actingAs($master)
        ->getJson('/_prueba/cliente-activo')
        ->assertOk()
        ->assertJson(['tenant_id' => null]);
});

it('deja sin cliente activo a un visitante sin sesión', function (): void {
    $this->getJson('/_prueba/cliente-activo')
        ->assertOk()
        ->assertJson(['tenant_id' => null]);
});
