<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Catalogs\Models\Site;
use App\Domain\Identity\Models\UserInvitation;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;

/**
 * Convierte una invitación vigente en un usuario del cliente (ACC-05).
 *
 * El correo queda verificado porque la persona llegó por el enlace enviado a él.
 * El usuario recibe el rol indicado en la invitación.
 */
final class AcceptInvitation
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly TenantContext $context,
    ) {}

    /**
     * @param  UserInvitation  $invitation  Invitación vigente (no vencida ni usada).
     * @param  string  $password  Contraseña ya validada con las reglas de SEG-01.
     *
     * @throws LogicException Si la invitación ya no se puede usar.
     */
    public function handle(UserInvitation $invitation, string $password): User
    {
        if (! $invitation->isUsable()) {
            throw new LogicException('La invitación venció o ya se usó.');
        }

        return DB::transaction(function () use ($invitation, $password): User {
            $user = new User([
                'name' => $invitation->name,
                'email' => $invitation->email,
                'password' => Hash::make($password),
            ]);
            $user->tenant_id = $invitation->tenant_id;
            $user->email_verified_at = now();
            $user->save();

            $user->assignTenantRole($invitation->role);
            $this->assignSites($user, $invitation);

            $invitation->accepted_at = now()->toImmutable();
            $invitation->save();

            $this->audit->record('invitation_accepted', 'Aceptó su invitación y creó su usuario', $user, $invitation);

            return $user;
        });
    }

    /**
     * Asigna los sitios de la invitación que sigan existiendo en el cliente (ROL-03).
     */
    private function assignSites(User $user, UserInvitation $invitation): void
    {
        $requested = $invitation->site_ids ?? [];

        if ($requested === []) {
            return;
        }

        $ids = $this->context->run(
            $invitation->tenant,
            fn () => Site::query()->whereIn('id', $requested)->pluck('id')->all(),
        );

        $user->sites()->attach($ids, ['tenant_id' => $invitation->tenant_id]);
    }
}
