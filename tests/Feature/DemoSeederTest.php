<?php

declare(strict_types=1);

use App\Domain\Catalogs\Models\Site;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Hash;

/*
| Cliente de demostración para el servidor de pruebas.
*/

it('crea el cliente demo con un usuario por rol y catálogos', function (): void {
    $this->seed(DemoSeeder::class);

    $tenant = Tenant::query()->where('name', DemoSeeder::TENANT_NAME)->sole();
    $manager = User::query()->where('email', 'gerente@demo.volkeo.mx')->sole();

    expect(User::query()->where('tenant_id', $tenant->id)->count())->toBe(count(DemoSeeder::USERS))
        ->and($manager->hasTenantRole(DefaultRole::OperationsManager))->toBeTrue()
        ->and(inTenant($tenant, fn () => Site::query()->count()))->toBe(3)
        ->and(inTenant($tenant, fn () => Truck::query()->count()))->toBe(3);
});

it('se puede correr varias veces sin duplicar ni cambiar contraseñas', function (): void {
    $this->seed(DemoSeeder::class);
    $hash = User::query()->where('email', 'admin@demo.volkeo.mx')->value('password');

    $this->seed(DemoSeeder::class);

    expect(Tenant::query()->where('name', DemoSeeder::TENANT_NAME)->count())->toBe(1)
        ->and(User::query()->where('email', 'admin@demo.volkeo.mx')->value('password'))->toBe($hash)
        ->and(inTenant(Tenant::query()->where('name', DemoSeeder::TENANT_NAME)->sole(), fn () => Site::query()->count()))->toBe(3);
});

it('usa DEMO_PASSWORD si está configurada', function (): void {
    config(['app.demo_password' => 'una-contraseña-demo-larga']);

    $this->seed(DemoSeeder::class);

    $user = User::query()->where('email', 'gerente@demo.volkeo.mx')->sole();
    expect(Hash::check('una-contraseña-demo-larga', $user->password))->toBeTrue();
});

it('el gerente demo puede entrar y ver los catálogos', function (): void {
    config(['app.demo_password' => 'una-contraseña-demo-larga']);
    $this->seed(DemoSeeder::class);

    $this->post('/login', ['email' => 'gerente@demo.volkeo.mx', 'password' => 'una-contraseña-demo-larga'])->assertRedirect('/panel');
    $this->get('/catalogos/camiones')->assertOk()->assertSee('C-101');
});

it('borra el usuario de prueba de la plantilla con contraseña conocida', function (): void {
    User::factory()->create(['email' => 'test@example.com']);

    $this->seed(DemoSeeder::class);

    expect(User::query()->where('email', 'test@example.com')->exists())->toBeFalse();
});
