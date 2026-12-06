<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Tenants\Models\Tenant;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * Persona con acceso a Volkeo.
 *
 * Los usuarios NO usan BelongsToTenant: el inicio de sesión busca por correo
 * antes de saber el cliente, y el correo es único en toda la plataforma.
 * El aislamiento se aplica a partir de su `tenant_id` (middleware IdentifyTenant).
 *
 * @property int $id
 * @property int|null $tenant_id Nulo para usuarios de plataforma (MASTER y soporte).
 * @property string $name
 * @property string $email
 * @property \Illuminate\Support\Carbon|null $email_verified_at
 * @property \Illuminate\Support\Carbon|null $two_factor_confirmed_at
 * @property-read Tenant|null $tenant
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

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
        return $this->isPlatformUser();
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
        ];
    }
}
