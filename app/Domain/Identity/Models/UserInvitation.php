<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Invitación para que una persona cree su usuario en un cliente (ACC-05).
 *
 * No usa BelongsToTenant: quien acepta la invitación aún no tiene sesión,
 * así que se busca por el hash del token, que es único y secreto. Los
 * listados para el administrador deben filtrar por `tenant_id` a mano.
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $email
 * @property string $name
 * @property DefaultRole $role Rol que recibirá al aceptar.
 * @property list<int>|null $site_ids Sitios que recibirá al aceptar (ROL-03).
 * @property string $token_hash
 * @property int|null $invited_by
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $accepted_at
 * @property-read Tenant $tenant
 */
class UserInvitation extends Model
{
    /** Horas que dura vigente una invitación. */
    public const int VALID_HOURS = 72;

    /** @var list<string> */
    protected $fillable = ['email', 'name', 'role', 'site_ids', 'expires_at'];

    /**
     * Calcula el hash con el que se guarda un token.
     */
    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Busca una invitación por su token en claro.
     */
    public static function findByToken(string $token): ?self
    {
        return self::query()->where('token_hash', self::hashToken($token))->first();
    }

    /**
     * Indica si todavía se puede aceptar: no vencida y no usada.
     */
    public function isUsable(): bool
    {
        return $this->accepted_at === null && $this->expires_at->isFuture();
    }

    /**
     * Cliente al que se invita.
     *
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Usuario que envió la invitación.
     *
     * @return BelongsTo<User, $this>
     */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => DefaultRole::class,
            'site_ids' => 'array',
            'expires_at' => 'immutable_datetime',
            'accepted_at' => 'immutable_datetime',
        ];
    }
}
