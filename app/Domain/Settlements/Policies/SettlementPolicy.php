<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Policies;

use App\Domain\Hauls\Support\HaulVisibility;
use App\Domain\Identity\Authorization\Permission;
use App\Domain\Settlements\Models\Settlement;
use App\Models\User;

/**
 * Permisos de los cortes (COR-02, matriz de la fase 0).
 *
 * Ver: administrador, finanzas y gerente de operaciones. El transportista y el
 * chofer verán solo los suyos en su portal (COR-04); mientras no estén ligados
 * a su transportista o chofer, no ven ninguno (falla cerrado).
 * Generar y cambiar un borrador: administrador y finanzas.
 */
final class SettlementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::SettlementsView->value) && HaulVisibility::seesAll($user);
    }

    public function view(User $user, Settlement $settlement): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::SettlementsGenerate->value);
    }

    /**
     * Descuentos y descartar: solo en borrador.
     */
    public function update(User $user, Settlement $settlement): bool
    {
        return $this->create($user) && $settlement->isDraft();
    }
}
