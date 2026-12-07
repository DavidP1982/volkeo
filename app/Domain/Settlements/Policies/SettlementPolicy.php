<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Policies;

use App\Domain\Hauls\Support\HaulVisibility;
use App\Domain\Identity\Authorization\Permission;
use App\Domain\Settlements\Enums\SettlementStatus;
use App\Domain\Settlements\Models\Settlement;
use App\Domain\Settlements\Support\SettlementVisibility;
use App\Models\User;

/**
 * Permisos de los cortes (COR-02, COR-03; matriz de la fase 0).
 *
 * - Ver: administrador, finanzas y gerente de operaciones, todos. El
 *   transportista y el chofer, solo los suyos autorizados o pagados (COR-04,
 *   SettlementVisibility).
 * - Exportar la relación de pago: quien lo ve y tiene exports.run.
 * - Generar, descuentos, revisar, regresar a borrador y descartar: quien
 *   genera cortes (administrador y finanzas).
 * - Autorizar y cancelar un corte autorizado: solo administrador. La regla de
 *   que quien generó no autoriza vive en AuthorizeSettlement.
 * - Marcar pagado: administrador y finanzas.
 */
final class SettlementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::SettlementsView->value)
            && (HaulVisibility::seesAll($user) || SettlementVisibility::isPortalUser($user));
    }

    public function view(User $user, Settlement $settlement): bool
    {
        return $this->viewAny($user) && SettlementVisibility::allows($user, $settlement);
    }

    /**
     * Descargar la relación de pago en Excel o PDF (COR-04).
     */
    public function export(User $user, Settlement $settlement): bool
    {
        return $user->can(Permission::ExportsRun->value) && $this->view($user, $settlement);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::SettlementsGenerate->value);
    }

    /**
     * Agregar o quitar descuentos: solo en borrador.
     */
    public function update(User $user, Settlement $settlement): bool
    {
        return $this->create($user) && $settlement->isDraft();
    }

    public function review(User $user, Settlement $settlement): bool
    {
        return $this->create($user) && $settlement->isDraft();
    }

    public function reopen(User $user, Settlement $settlement): bool
    {
        return $this->create($user) && $settlement->status === SettlementStatus::Reviewed;
    }

    public function approve(User $user, Settlement $settlement): bool
    {
        return $user->can(Permission::SettlementsAuthorize->value)
            && $settlement->status === SettlementStatus::Reviewed;
    }

    public function markPaid(User $user, Settlement $settlement): bool
    {
        return $user->can(Permission::SettlementsMarkPaid->value)
            && $settlement->status === SettlementStatus::Authorized;
    }

    /**
     * Borrador o revisado: quien genera. Autorizado: solo quien autoriza.
     */
    public function cancel(User $user, Settlement $settlement): bool
    {
        return match ($settlement->status) {
            SettlementStatus::Draft, SettlementStatus::Reviewed => $this->create($user),
            SettlementStatus::Authorized => $user->can(Permission::SettlementsAuthorize->value),
            default => false,
        };
    }
}
