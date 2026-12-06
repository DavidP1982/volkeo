<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Policies;

use App\Domain\Identity\Authorization\Permission;

/**
 * Permisos sobre transportistas (CAT-06).
 */
final class CarrierPolicy extends CatalogPolicy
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
