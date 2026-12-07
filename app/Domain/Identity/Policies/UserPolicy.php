<?php

declare(strict_types=1);

namespace App\Domain\Identity\Policies;

use App\Domain\Identity\Authorization\Permission;
use App\Models\User;

/**
 * Quién administra los usuarios del cliente (ACC-05, ROL-03).
 *
 * Solo con users.manage (el administrador del cliente) y solo usuarios de
 * su mismo cliente. Los usuarios de plataforma no se administran aquí.
 */
final class UserPolicy
{
    /**
     * Ver la lista de usuarios e invitaciones.
     */
    public function viewAny(User $actor): bool
    {
        return ! $actor->isPlatformUser() && $actor->can(Permission::UsersManage->value);
    }

    /**
     * Invitar a una persona.
     */
    public function create(User $actor): bool
    {
        return $this->viewAny($actor);
    }

    /**
     * Cambiar roles y sitios de un usuario del mismo cliente.
     */
    public function update(User $actor, User $member): bool
    {
        return $this->viewAny($actor)
            && ! $member->isPlatformUser()
            && $member->tenant_id === $actor->tenant_id;
    }
}
