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
use Laravel\Cashier\Billable;

/**
 * Cliente de Volkeo: la empresa que contrata la plataforma.
 *
 * Todo dato operativo (sitios, camiones, acarreos, cortes) pertenece a un
 * cliente mediante la columna `tenant_id`. Ver docs/adr/0003.
 *
 * Es también quien paga en Stripe (Laravel Cashier, COM-03): la suscripción y
 * los créditos son del cliente, no de un usuario. Ver docs/adr/0011.
 *
 * @property int $id
 * @property string $name Nombre comercial.
 * @property string|null $legal_name Razón social.
 * @property string|null $rfc RFC para facturación.
 * @property string|null $fiscal_regime Régimen fiscal del SAT (601, 612, 626...), COM-05.
 * @property string|null $tax_zip_code Código postal del domicilio fiscal.
 * @property string|null $cfdi_use Uso del CFDI (G03, S01...).
 * @property string|null $billing_email Correo al que se envían las facturas.
 * @property string $timezone Zona horaria en la que se muestran fechas y horas.
 * @property TenantStatus $status
 * @property CarbonImmutable|null $suspended_at Suspendido por MASTER (MAS-01).
 * @property string|null $suspension_reason
 * @property string|null $status_before_suspension Estatus al que regresa al reactivarlo.
 * @property CarbonImmutable|null $trial_ends_at
 * @property string|null $stripe_id Cliente en Stripe (COM-03).
 * @property string|null $pm_type
 * @property string|null $pm_last_four
 * @property int $credit_balance Saldo de créditos; solo lo cambia CreditLedger.
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[UseFactory(TenantFactory::class)]
class Tenant extends Model
{
    use Billable;

    /** @use HasFactory<TenantFactory> */
    use HasFactory;

    use SoftDeletes;

    /** @var array<string, mixed> */
    protected $attributes = ['credit_balance' => 0];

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
     * Indica si tiene los datos que pide un CFDI 4.0 a su nombre (COM-05).
     */
    public function hasFiscalData(): bool
    {
        return filled($this->legal_name) && filled($this->rfc) && filled($this->fiscal_regime)
            && filled($this->tax_zip_code) && filled($this->cfdi_use);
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
            'suspended_at' => 'immutable_datetime',
            'credit_balance' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
