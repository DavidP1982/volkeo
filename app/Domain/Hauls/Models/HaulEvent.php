<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Models;

use App\Models\User;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Renglón del historial de un acarreo (regla 6 de CLAUDE.md): registro,
 * foto, validación, rechazo o corrección, con el antes, el después y el motivo.
 *
 * Solo se agregan renglones: nunca se editan ni se borran.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $haul_id
 * @property string $action created, photo_added, validated, rejected, corrected
 * @property array<string, mixed>|null $before
 * @property array<string, mixed>|null $after
 * @property string|null $reason
 * @property int|null $user_id
 * @property int|null $device_id
 * @property CarbonImmutable $created_at
 * @property-read User|null $user
 */
class HaulEvent extends Model
{
    use BelongsToTenant;

    public const string CREATED = 'created';

    public const string PHOTO_ADDED = 'photo_added';

    public const string VALIDATED = 'validated';

    public const string REJECTED = 'rejected';

    public const string CORRECTED = 'corrected';

    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('El historial de un acarreo no se edita.');
        });
        static::deleting(function (): never {
            throw new LogicException('El historial de un acarreo no se borra.');
        });
    }

    /**
     * Agrega un renglón al historial de $haul por una acción de un usuario.
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public static function log(Haul $haul, string $action, User $user, ?array $before, ?array $after, ?string $reason = null): self
    {
        $event = new self;
        $event->forceFill([
            'haul_id' => $haul->id,
            'action' => $action,
            'before' => $before,
            'after' => $after,
            'reason' => $reason,
            'user_id' => $user->id,
        ])->save();

        return $event;
    }

    /**
     * Texto de la acción para el historial.
     */
    public function label(): string
    {
        return match ($this->action) {
            self::CREATED => 'Registrado',
            self::PHOTO_ADDED => 'Foto agregada',
            self::VALIDATED => 'Validado',
            self::REJECTED => 'Rechazado',
            self::CORRECTED => 'Corregido',
            default => $this->action,
        };
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'before' => 'array',
            'after' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }
}
