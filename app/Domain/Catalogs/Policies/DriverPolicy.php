<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Policies;

use App\Domain\Identity\Authorization\Permission;

/**
 * Permisos sobre choferes (CAT-06); van con los transportistas.
 */
final class DriverPolicy extends CatalogPolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::CarriersView;
    }

    protected function managePermission(): Permission
    {
        return Permission::CarriersManage;
    }
}
