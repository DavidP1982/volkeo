<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Configuración de Pest
|--------------------------------------------------------------------------
|
| Las pruebas de tests/Feature usan la aplicación completa de Laravel
| (Tests\TestCase) y una base de datos limpia en cada prueba.
| Las pruebas de tests/Unit no cargan Laravel: son lógica pura.
|
*/

pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/**
 * Ejecuta $callback con $tenant como cliente activo, por ejemplo para crear
 * datos de prueba de modelos que usan BelongsToTenant.
 *
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function inTenant(App\Domain\Tenants\Models\Tenant $tenant, Closure $callback): mixed
{
    return app(App\Support\Tenancy\TenantContext::class)->run($tenant, $callback);
}
