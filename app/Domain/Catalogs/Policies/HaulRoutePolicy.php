<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Policies;

use App\Domain\Identity\Authorization\Permission;

/**
 * Permisos sobre rutas (CAT-07); van con los sitios que conectan.
 */
final class HaulRoutePolicy extends CatalogPolicy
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
