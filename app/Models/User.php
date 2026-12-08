<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Catalogs\Models\Site;
use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Identity\Authorization\PlatformRole;
use App\Domain\Tenants\Models\Tenant;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * Persona con acceso a Volkeo.
 *
 * Los usuarios NO usan BelongsToTenant: el inicio de sesión busca por correo
 * antes de saber el cliente, y el correo es único en toda la plataforma.
 * El aislamiento se aplica a partir de su `tenant_id` (middleware IdentifyTenant).
 *
 * @property int $id
 * @property int|null $tenant_id Nulo para usuarios de plataforma (MASTER y soporte).
 * @property PlatformRole|null $platform_role Solo para usuarios de plataforma.
 * @property string $name
 * @property string $email
 * @property \Illuminate\Support\Carbon|null $email_verified_at
 * @property \Illuminate\Support\Carbon|null $two_factor_confirmed_at
 * @property-read Tenant|null $tenant
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, TwoFactorAuthenticatable;

    /**
     * Cliente al que pertenece el usuario.
     *
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Sitios asignados (ROL-03). Residente, checador y consulta solo ven
     * acarreos de estos sitios. El scope de Site limita la lista al cliente activo.
     *
     * @return BelongsToMany<Site, $this>
     */
    public function sites(): BelongsToMany
    {
        return $this->belongsToMany(Site::class)->withTimestamps();
    }

    /**
     * Indica si es un usuario de plataforma (MASTER o soporte), sin cliente.
     */
    public function isPlatformUser(): bool
    {
        return $this->tenant_id === null;
    }

    /**
     * Indica si el usuario debe tener 2FA activo para usar el panel (ACC-02).
     *
     * Hoy aplica a usuarios de plataforma. Al agregar roles (ROL-01) se suma
     * el rol de administrador cliente.
     */
    public function requiresTwoFactor(): bool
    {
        if ($this->isPlatformUser()) {
            return true;
        }

        return $this->hasTenantRole(DefaultRole::Admin);
    }

    /**
     * Indica si el usuario tiene un rol en su propio cliente.
     *
     * Consulta dentro del cliente del usuario, sin importar el cliente activo.
     */
    public function hasTenantRole(DefaultRole $role): bool
    {
        if ($this->tenant === null) {
            return false;
        }

        return app(TenantContext::class)->run(
            $this->tenant,
            fn (): bool => $this->roles()->where('name', $role->value)->exists(),
        );
    }

    /**
     * Asigna un rol del cliente del usuario.
     *
     * @throws \LogicException Si es un usuario de plataforma.
     */
    public function assignTenantRole(DefaultRole $role): void
    {
        if ($this->tenant === null) {
            throw new \LogicException('Un usuario de plataforma no tiene roles de cliente.');
        }

        app(TenantContext::class)->run($this->tenant, function () use ($role): void {
            $this->assignRole($role->value);
            $this->unsetRelation('roles');
        });

        app(AuditLogger::class)->record(
            'role_assigned',
            "Se asignó el rol {$role->label()}",
            causer: auth()->user() instanceof self ? auth()->user() : null,
            subject: $this,
            tenantId: $this->tenant_id,
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'platform_role' => PlatformRole::class,
        ];
    }
}
