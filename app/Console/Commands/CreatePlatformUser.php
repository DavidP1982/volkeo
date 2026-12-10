<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Identity\Authorization\PlatformRole;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Da de alta a alguien del equipo de Volkeo (MASTER o soporte), sin cliente.
 *
 * La contraseña es aleatoria y nadie la conoce: la persona define la suya con
 * el enlace de recuperación que se le envía por correo. Al entrar, el panel
 * le pide activar la verificación en dos pasos (ACC-02).
 */
final class CreatePlatformUser extends Command
{
    /** @var string */
    protected $signature = 'volkeo:crear-plataforma
        {email : Correo de la persona}
        {nombre : Nombre visible}
        {--soporte : Rol de soporte (solo consulta); sin esto, MASTER}';

    /** @var string */
    protected $description = 'Da de alta a un usuario de plataforma (MASTER o soporte)';

    public function handle(AuditLogger $audit): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        $name = trim((string) $this->argument('nombre'));

        $validator = Validator::make(['email' => $email, 'nombre' => $name], [
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'nombre' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $role = $this->option('soporte') ? PlatformRole::Support : PlatformRole::Master;

        $user = new User;
        $user->forceFill([
            'tenant_id' => null,
            'platform_role' => $role,
            'name' => $name,
            'email' => $email,
            'email_verified_at' => now(),
            'password' => Hash::make(Str::password(40)),
        ])->save();

        $audit->record(
            event: 'platform_user_created',
            description: "Alta de usuario de plataforma ({$role->value}).",
            subject: $user,
            properties: ['role' => $role->value],
        );

        $status = Password::sendResetLink(['email' => $email]);
        $this->info($status === Password::RESET_LINK_SENT
            ? "Listo. Se envió a {$email} el enlace para definir su contraseña."
            : "Usuario creado, pero no se pudo enviar el correo ({$status}). Puede usar \"¿Olvidaste tu contraseña?\" en el inicio de sesión.");

        return self::SUCCESS;
    }
}
