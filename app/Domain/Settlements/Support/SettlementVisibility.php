<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Support;

use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Driver;
use App\Domain\Hauls\Support\HaulVisibility;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Settlements\Enums\SettlementStatus;
use App\Domain\Settlements\Models\Settlement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Qué cortes ve cada usuario (COR-04, matriz de la fase 0).
 *
 * - Administrador, gerente y finanzas: todos.
 * - Transportista: los de su transportista (carriers.user_id).
 * - Chofer: los suyos (drivers.user_id).
 *
 * El transportista y el chofer solo ven cortes autorizados o pagados: los
 * borradores y revisados son trabajo interno del cliente y aún pueden cambiar.
 * Sin transportista o chofer ligado no ven ninguno (falla cerrado).
 */
final class SettlementVisibility
{
    /** Estatus que ve el portal del transportista y del chofer. */
    public const array PORTAL_STATUSES = [SettlementStatus::Authorized, SettlementStatus::Paid];

    /**
     * Indica si el usuario entra al portal (ve solo sus cortes).
     */
    public static function isPortalUser(User $user): bool
    {
        return ! HaulVisibility::seesAll($user)
            && ($user->hasRole(DefaultRole::Carrier->value) || $user->hasRole(DefaultRole::Driver->value));
    }

    /**
     * Limita la consulta a los cortes que el usuario puede ver.
     *
     * @param  Builder<Settlement>  $query
     * @return Builder<Settlement>
     */
    public static function apply(Builder $query, User $user): Builder
    {
        if (HaulVisibility::seesAll($user)) {
            return $query;
        }

        return $query
            ->whereIn('status', self::PORTAL_STATUSES)
            ->where(function (Builder $scoped) use ($user): void {
                $scoped->whereRaw('1 = 0');

                if ($user->hasRole(DefaultRole::Carrier->value)) {
                    $scoped->orWhereIn('carrier_id', Carrier::query()->where('user_id', $user->id)->select('id'));
                }

                if ($user->hasRole(DefaultRole::Driver->value)) {
                    $scoped->orWhereIn('driver_id', Driver::query()->where('user_id', $user->id)->select('id'));
                }
            });
    }

    /**
     * Indica si el usuario puede ver este corte.
     */
    public static function allows(User $user, Settlement $settlement): bool
    {
        return self::apply(Settlement::query()->whereKey($settlement->id), $user)->exists();
    }
}
