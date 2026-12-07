<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Policies;

use App\Domain\Hauls\Support\HaulVisibility;
use App\Domain\Identity\Authorization\Permission;
use App\Models\User;

/**
 * Quién ve y edita tarifas (COR-01).
 *
 * Editar: rates.manage (administrador y finanzas). Ver la lista: rates.view
 * solo para quien ve todos los acarreos del cliente; el transportista verá
 * sus tarifas en su portal, no la lista completa.
 */
final class RatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::RatesManage->value)
            || ($user->can(Permission::RatesView->value) && HaulVisibility::seesAll($user));
    }

    public function view(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::RatesManage->value);
    }

    public function update(User $user): bool
    {
        return $this->create($user);
    }
}
