<?php

declare(strict_types=1);

namespace App\Domain\Capture\Policies;

use App\Domain\Catalogs\Policies\CatalogPolicy;
use App\Domain\Identity\Authorization\Permission;
use App\Models\User;

/**
 * Permisos sobre dispositivos de captura (CAP-05): ver con devices.view;
 * dar de alta, generar códigos y revocar con devices.manage.
 */
final class DevicePolicy extends CatalogPolicy
{
    /**
     * Puede generar un código de vinculación (y con ello anular la llave vigente).
     */
    public function pair(User $user): bool
    {
        return $this->update($user);
    }

    /**
     * Puede dar de baja el dispositivo.
     */
    public function revoke(User $user): bool
    {
        return $this->update($user);
    }

    protected function viewPermission(): Permission
    {
        return Permission::DevicesView;
    }

    protected function managePermission(): Permission
    {
        return Permission::DevicesManage;
    }
}
