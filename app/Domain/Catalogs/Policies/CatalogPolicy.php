<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Policies;

use App\Domain\Identity\Authorization\Permission;
use App\Models\User;

/**
 * Reglas comunes de los catálogos: ver con el permiso "*.view" y
 * crear o editar con "*.manage" (matriz de permisos de la fase 0).
 *
 * El aislamiento por cliente no se decide aquí: el global scope de
 * BelongsToTenant hace que un registro de otro cliente ni siquiera se encuentre.
 */
abstract class CatalogPolicy
{
    abstract protected function viewPermission(): Permission;

    abstract protected function managePermission(): Permission;

    /**
     * Puede ver la lista del catálogo.
     */
    public function viewAny(User $user): bool
    {
        return $user->can($this->viewPermission()->value) || $user->can($this->managePermission()->value);
    }

    /**
     * Puede ver un registro.
     */
    public function view(User $user): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Puede dar de alta registros.
     */
    public function create(User $user): bool
    {
        return $user->can($this->managePermission()->value);
    }

    /**
     * Puede editar o desactivar un registro.
     */
    public function update(User $user): bool
    {
        return $user->can($this->managePermission()->value);
    }
}
