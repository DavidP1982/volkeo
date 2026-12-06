<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Policies;

use App\Domain\Identity\Authorization\Permission;

/**
 * Permisos sobre camiones y sus QR (CAT-03, CAT-04).
 */
final class TruckPolicy extends CatalogPolicy
{
    protected function viewPermission(): Permission
    {
        return Permission::TrucksView;
    }

    protected function managePermission(): Permission
    {
        return Permission::TrucksManage;
    }
}
