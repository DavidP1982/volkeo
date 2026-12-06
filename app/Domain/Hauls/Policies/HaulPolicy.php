<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Policies;

use App\Domain\Hauls\Models\Haul;
use App\Domain\Hauls\Support\HaulVisibility;
use App\Domain\Identity\Authorization\Permission;
use App\Models\User;

/**
 * Permisos sobre acarreos (ACA-01, 02, 03).
 *
 * Ver: hauls.view más el alcance del rol (HaulVisibility).
 * Validar, rechazar o corregir: hauls.validate, y nunca dentro de un corte (regla 6).
 */
final class HaulPolicy
{
    /**
     * Puede abrir el listado.
     */
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::HaulsView->value);
    }

    /**
     * Puede ver el detalle de este acarreo.
     */
    public function view(User $user, Haul $haul): bool
    {
        return $this->viewAny($user) && HaulVisibility::allows($user, $haul);
    }

    /**
     * Puede validar, rechazar o corregir el acarreo.
     */
    public function review(User $user, Haul $haul): bool
    {
        return $user->can(Permission::HaulsValidate->value)
            && $haul->settlement_id === null
            && HaulVisibility::allows($user, $haul);
    }

    /**
     * Puede descargar el listado en Excel o PDF (ACA-04).
     */
    public function export(User $user): bool
    {
        return $this->viewAny($user) && $user->can(Permission::ExportsRun->value);
    }

    /**
     * Puede revisar acarreos en general (para mostrar acciones en el listado).
     */
    public function reviewAny(User $user): bool
    {
        return $user->can(Permission::HaulsValidate->value);
    }
}
