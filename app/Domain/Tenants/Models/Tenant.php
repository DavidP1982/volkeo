<?php

declare(strict_types=1);

namespace App\Domain\Tenants\Models;

use App\Domain\Identity\Actions\CreateDefaultRoles;
use App\Domain\Tenants\Enums\TenantStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Cliente de Volkeo: la empresa que contrata la plataforma.
 *
 * Todo dato operativo (sitios, camiones, acarreos, cortes) pertenece a un
 * cliente mediante la columna `tenant_id`. Ver docs/adr/0003.
 *
 * @property int $id
 * @property string $name Nombre comercial.
 * @property string|null $legal_name Razón social.
 * @property string|null $rfc RFC para facturación.
 * @property string $timezone Zona horaria en la que se muestran fechas y horas.
 * @property TenantStatus $status
 * @property CarbonImmutable|null $trial_ends_at
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[UseFactory(TenantFactory::class)]
class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory;

    use SoftDeletes;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'legal_name',
        'rfc',
        'timezone',
        'status',
        'trial_ends_at',
    ];

    /**
     * Al crear un cliente se crean sus roles precargados (ROL-01).
     */
    protected static function booted(): void
    {
        static::created(function (Tenant $tenant): void {
            app(CreateDefaultRoles::class)->handle($tenant);
        });
    }

    /**
     * Usuarios que pertenecen a este cliente.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Indica si el cliente puede operar (no está suspendido).
     */
    public function canOperate(): bool
    {
        return $this->status->canOperate();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TenantStatus::class,
            'trial_ends_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
