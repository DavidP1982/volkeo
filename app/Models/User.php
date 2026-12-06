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
 * @property-read Tenant|null $tenant
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
