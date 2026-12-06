<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Policies;

use App\Domain\Identity\Authorization\Permission;

/**
 * Permisos sobre sitios y sus frentes (CAT-01).
 */
final class SitePolicy extends CatalogPolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::SitesView;
    }

    protected function managePermission(): Permission
    {
        return Permission::SitesManage;
    }
}
