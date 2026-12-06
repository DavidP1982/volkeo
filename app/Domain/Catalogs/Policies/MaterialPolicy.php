<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Policies;

use App\Domain\Identity\Authorization\Permission;

/**
 * Permisos sobre materiales (CAT-05).
 */
final class MaterialPolicy extends CatalogPolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::MaterialsView;
    }

    protected function managePermission(): Permission
    {
        return Permission::MaterialsManage;
    }
}
