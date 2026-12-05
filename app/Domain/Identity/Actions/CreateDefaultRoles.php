<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Identity\Authorization\Permission;
use App\Domain\Tenants\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Crea los roles precargados de un cliente con sus permisos (ROL-01).
 *
 * Es idempotente: se puede volver a correr para sincronizar los roles de un
 * cliente existente cuando cambia la matriz de permisos.
 */
final class CreateDefaultRoles
{
    public function __construct(private readonly TenantContext $context) {}

    public function handle(Tenant $tenant): void
    {
        foreach (Permission::values() as $name) {
            PermissionModel::findOrCreate($name, 'web');
        }

        $this->context->run($tenant, function () use ($tenant): void {
            foreach (DefaultRole::cases() as $defaultRole) {
                $role = Role::query()->firstOrCreate([
                    'name' => $defaultRole->value,
                    'guard_name' => 'web',
                    'tenant_id' => $tenant->id,
                ]);

                $role->syncPermissions(array_map(
                    fn (Permission $permission): string => $permission->value,
                    $defaultRole->permissions(),
                ));
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
