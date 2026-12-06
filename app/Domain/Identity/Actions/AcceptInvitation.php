<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Models\UserInvitation;
use App\Models\User;
use App\Support\Audit\AuditLogger;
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
    public function __construct(private readonly AuditLogger $audit) {}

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

            $invitation->accepted_at = now()->toImmutable();
            $invitation->save();

            $this->audit->record('invitation_accepted', 'Aceptó su invitación y creó su usuario', $user, $invitation);

            return $user;
        });
    }
}
