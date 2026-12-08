<?php

declare(strict_types=1);

namespace App\Domain\Tenants\Actions;

use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Tenants\Enums\TenantStatus;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Registro en línea de un cliente nuevo (COM-01).
 *
 * Crea el cliente en prueba gratuita (COM-02), su primer usuario como
 * administrador y le envía el correo para confirmar su dirección. Hasta que
 * la confirme no entra al panel; después se le pide activar 2FA (ACC-02).
 */
final readonly class RegisterTenant
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  string  $password  Ya validada con las reglas de SEG-01.
     */
    public function handle(string $company, string $name, string $email, string $password): User
    {
        $user = DB::transaction(function () use ($company, $name, $email, $password): User {
            $tenant = Tenant::query()->create([
                'name' => $company,
                'status' => TenantStatus::Trial,
                'trial_ends_at' => now()->addDays((int) config('volkeo.trial.days')),
            ]);

            $user = new User([
                'name' => $name,
                'email' => mb_strtolower($email),
                'password' => Hash::make($password),
            ]);
            $user->tenant_id = $tenant->id;
            $user->save();

            $user->assignTenantRole(DefaultRole::Admin);

            $this->audit->record(
                event: 'tenant_registered',
                description: "Registró el cliente {$tenant->name} en prueba gratuita",
                causer: $user,
                subject: $tenant,
                tenantId: $tenant->id,
            );

            return $user;
        });

        try {
            $user->sendEmailVerificationNotification();
        } catch (TransportExceptionInterface $exception) {
            // El registro ya quedó; desde la pantalla de confirmación puede pedir el correo otra vez.
            report($exception);
        }

        return $user;
    }
}
