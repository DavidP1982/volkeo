<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Support;

use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Driver;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;

/**
 * Qué acarreos ve cada usuario dentro de su cliente (matriz de la fase 0).
 *
 * - Administrador, gerente, residente, finanzas y consulta: todos.
 *   (Limitar residente y consulta a sus sitios llega con la asignación de sitios.)
 * - Transportista: los de su transportista (carriers.user_id).
 * - Chofer: los suyos (drivers.user_id).
 * - Checador: los que capturó hoy.
 *
 * Con varios roles limitados se suman sus alcances. El aislamiento entre
 * clientes no depende de esto: lo garantiza el global scope.
 */
final class HaulVisibility
{
    private const array FULL_ACCESS = [
        DefaultRole::Admin, DefaultRole::OperationsManager, DefaultRole::Resident,
        DefaultRole::Finance, DefaultRole::Viewer,
    ];

    /**
     * Indica si el usuario ve todos los acarreos de su cliente.
     */
    public static function seesAll(User $user): bool
    {
        $roles = $user->getRoleNames()->all();

        foreach (self::FULL_ACCESS as $role) {
            if (in_array($role->value, $roles, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Limita la consulta a los acarreos que el usuario puede ver.
     *
     * @param  Builder<Haul>  $query
     * @return Builder<Haul>
     */
    public static function apply(Builder $query, User $user): Builder
    {
        if (self::seesAll($user)) {
            return $query;
        }

        $roles = $user->getRoleNames()->all();
        $timezone = app(TenantContext::class)->get()->timezone ?? 'UTC';

        return $query->where(function (Builder $scoped) use ($user, $roles, $timezone): void {
            $scoped->whereRaw('1 = 0');

            if (in_array(DefaultRole::Carrier->value, $roles, true)) {
                $scoped->orWhereIn('carrier_id', Carrier::query()->where('user_id', $user->id)->select('id'));
            }

            if (in_array(DefaultRole::Driver->value, $roles, true)) {
                $scoped->orWhereIn('driver_id', Driver::query()->where('user_id', $user->id)->select('id'));
            }

            if (in_array(DefaultRole::Checker->value, $roles, true)) {
                $scoped->orWhere(fn (Builder $own) => $own
                    ->where('user_id', $user->id)
                    ->where('occurred_at', '>=', now($timezone)->startOfDay()->utc()));
            }
        });
    }

    /**
     * Indica si el usuario puede ver este acarreo.
     */
    public static function allows(User $user, Haul $haul): bool
    {
        return self::apply(Haul::query()->whereKey($haul->id), $user)->exists();
    }
}
