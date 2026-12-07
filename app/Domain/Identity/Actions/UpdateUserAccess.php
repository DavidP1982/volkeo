<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Catalogs\Models\Site;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cambia los roles y los sitios asignados de un usuario del cliente (ROL-03).
 *
 * Reglas para no dejar al cliente sin administrador: nadie se quita a sí
 * mismo el rol de administrador, y siempre queda al menos uno.
 */
final readonly class UpdateUserAccess
{
    public function __construct(
        private AuditLogger $audit,
        private TenantContext $context,
    ) {}

    /**
     * @param  User  $actor  Administrador que hace el cambio (ya autorizado).
     * @param  User  $member  Usuario del mismo cliente.
     * @param  list<DefaultRole>  $roles  Roles nuevos; al menos uno.
     * @param  list<int>  $siteIds  Sitios ya validados del cliente activo.
     *
     * @throws ValidationException Si el cambio dejaría al cliente sin administrador.
     */
    public function handle(User $actor, User $member, array $roles, array $siteIds): void
    {
        $tenant = $member->tenant;
        if ($tenant === null) {
            throw new \LogicException('Un usuario de plataforma no tiene roles de cliente.');
        }

        $this->context->run($tenant, function () use ($actor, $member, $roles, $siteIds): void {
            $newRoles = array_values(array_unique(array_map(fn (DefaultRole $role): string => $role->value, $roles)));
            $oldRoles = $member->getRoleNames()->sort()->values()->all();
            $losesAdmin = in_array(DefaultRole::Admin->value, $oldRoles, true)
                && ! in_array(DefaultRole::Admin->value, $newRoles, true);

            if ($losesAdmin && $member->is($actor)) {
                throw ValidationException::withMessages(['roles' => 'No puedes quitarte a ti mismo el rol de administrador.']);
            }

            if ($losesAdmin && $this->adminCount() <= 1) {
                throw ValidationException::withMessages(['roles' => 'El cliente debe tener al menos un administrador.']);
            }

            $oldSites = $member->sites()->pluck('sites.id')->map(fn (mixed $id): int => (int) $id)->sort()->values()->all();
            $newSites = Site::query()->whereIn('id', $siteIds)->pluck('id')->map(fn (mixed $id): int => (int) $id)->sort()->values()->all();

            DB::transaction(function () use ($member, $newRoles, $newSites): void {
                $member->syncRoles($newRoles);
                $member->unsetRelation('roles');
                $member->sites()->syncWithPivotValues($newSites, ['tenant_id' => $member->tenant_id]);
            });

            sort($newRoles);
            $changes = [];
            if ($oldRoles !== $newRoles) {
                $changes['roles'] = ['from' => $oldRoles, 'to' => $newRoles];
            }
            if ($oldSites !== $newSites) {
                $changes['sites'] = ['from' => $oldSites, 'to' => $newSites];
            }

            if ($changes !== []) {
                $this->audit->record(
                    event: 'user_access_updated',
                    description: 'Cambió los roles o sitios de '.$member->email,
                    causer: $actor,
                    subject: $member,
                    properties: $changes,
                );
            }
        });
    }

    /**
     * Administradores del cliente activo.
     */
    private function adminCount(): int
    {
        return User::query()
            ->where('tenant_id', $this->context->id())
            ->role(DefaultRole::Admin->value)
            ->count();
    }
}
