<?php

declare(strict_types=1);

use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Identity\Authorization\Permission;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Spatie\Permission\Models\Role;

/*
| Roles precargados y permisos por cliente (ROL-01), según la matriz de la fase 0.
*/

it('crea los 8 roles precargados al dar de alta un cliente', function (): void {
    $tenant = Tenant::factory()->create();

    $names = app(TenantContext::class)->run($tenant, fn () => Role::query()
        ->where('tenant_id', $tenant->id)
        ->orderBy('name')
        ->pluck('name')
        ->all());

    $expected = array_map(fn (DefaultRole $role): string => $role->value, DefaultRole::cases());
    sort($expected);

    expect($names)->toBe($expected);
});

it('da al administrador todos los permisos', function (): void {
    $admin = User::factory()->withRole(DefaultRole::Admin)->create();

    $granted = app(TenantContext::class)->run($admin->tenant, fn () => $admin->getAllPermissions()->pluck('name')->sort()->values()->all());

    $all = Permission::values();
    sort($all);

    expect($granted)->toBe($all);
});

dataset('matriz', [
    'checador captura acarreos' => [DefaultRole::Checker, Permission::HaulsCapture, true],
    'checador no ve cortes' => [DefaultRole::Checker, Permission::SettlementsView, false],
    'finanzas genera cortes' => [DefaultRole::Finance, Permission::SettlementsGenerate, true],
    'finanzas no autoriza cortes' => [DefaultRole::Finance, Permission::SettlementsAuthorize, false],
    'solo el admin autoriza cortes (gerente)' => [DefaultRole::OperationsManager, Permission::SettlementsAuthorize, false],
    'residente valida acarreos' => [DefaultRole::Resident, Permission::HaulsValidate, true],
    'residente no administra usuarios' => [DefaultRole::Resident, Permission::UsersManage, false],
    'transportista ve sus cortes' => [DefaultRole::Carrier, Permission::SettlementsView, true],
    'transportista no captura' => [DefaultRole::Carrier, Permission::HaulsCapture, false],
    'chofer no ve el panel' => [DefaultRole::Driver, Permission::DashboardView, false],
    'consulta no valida' => [DefaultRole::Viewer, Permission::HaulsValidate, false],
    'gerente no ve facturación' => [DefaultRole::OperationsManager, Permission::BillingView, false],
    'finanzas ve facturación' => [DefaultRole::Finance, Permission::BillingView, true],
    'solo el admin crea tokens de API (finanzas)' => [DefaultRole::Finance, Permission::ApiTokensManage, false],
]);

it('aplica la matriz de permisos', function (DefaultRole $role, Permission $permission, bool $allowed): void {
    $user = User::factory()->withRole($role)->create();

    $can = app(TenantContext::class)->run($user->tenant, fn (): bool => $user->hasPermissionTo($permission->value));

    expect($can)->toBe($allowed);
})->with('matriz');

it('no extiende un rol de un cliente a otro cliente', function (): void {
    $admin = User::factory()->withRole(DefaultRole::Admin)->create();
    $other = Tenant::factory()->create();

    $canInOther = app(TenantContext::class)->run($other, function () use ($admin): bool {
        $admin->unsetRelation('roles')->unsetRelation('permissions');

        return $admin->hasRole(DefaultRole::Admin->value);
    });

    expect($canInOther)->toBeFalse()
        ->and($admin->hasTenantRole(DefaultRole::Admin))->toBeTrue();
});

it('permite volver a sincronizar los roles sin duplicarlos', function (): void {
    $tenant = Tenant::factory()->create();

    app(App\Domain\Identity\Actions\CreateDefaultRoles::class)->handle($tenant);

    expect(Role::query()->where('tenant_id', $tenant->id)->count())->toBe(count(DefaultRole::cases()));
});

it('no permite fijar el cliente de permisos fuera de TenantContext', function (): void {
    setPermissionsTeamId(1);
})->throws(LogicException::class);
