<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Models;

use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Driver;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Settlements\Enums\SettlementStatus;
use App\Domain\Settlements\Support\Decimal;
use App\Models\User;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Corte de pago de un periodo para un transportista o un chofer (COR-02).
 *
 * Guarda los totales para listar sin recalcular; el detalle está en
 * settlement_lines y los descuentos en settlement_deductions.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $number Folio consecutivo dentro del cliente.
 * @property int|null $carrier_id
 * @property int|null $driver_id
 * @property CarbonImmutable $period_from Primer día, en la zona del cliente.
 * @property CarbonImmutable $period_to Último día, incluido.
 * @property SettlementStatus $status
 * @property int $trips
 * @property string $volume
 * @property string $gross_amount
 * @property string $deductions_amount
 * @property string $net_amount
 * @property string|null $notes
 * @property int $generated_by
 * @property int|null $cancelled_by
 * @property CarbonImmutable|null $cancelled_at
 * @property string|null $cancel_reason
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 * @property-read Carrier|null $carrier
 * @property-read Driver|null $driver
 * @property-read User $generator
 * @property-read Collection<int, SettlementLine> $lines
 * @property-read Collection<int, SettlementDeduction> $deductions
 */
class Settlement extends Model
{
    use BelongsToTenant;

    /** @var list<string> */
    protected $fillable = [
        'number', 'carrier_id', 'driver_id', 'period_from', 'period_to', 'status',
        'trips', 'volume', 'gross_amount', 'deductions_amount', 'net_amount', 'notes', 'generated_by',
    ];

    /**
     * Folio que ve el usuario, por ejemplo "C-0007".
     */
    public function folio(): string
    {
        return 'C-'.str_pad((string) $this->number, 4, '0', STR_PAD_LEFT);
    }

    /**
     * A quién se le paga: el transportista o el chofer.
     */
    public function payeeName(): string
    {
        return $this->carrier->name ?? $this->driver->name ?? '—';
    }

    /**
     * Indica si aún se puede cambiar (descuentos, descartar).
     */
    public function isDraft(): bool
    {
        return $this->status === SettlementStatus::Draft;
    }

    /**
     * Recalcula descuentos y neto a partir de los descuentos guardados.
     *
     * Se usa al agregar o quitar un descuento; el bruto no cambia porque las
     * líneas quedan congeladas al generar el corte.
     */
    public function refreshDeductions(): void
    {
        $cents = 0;
        foreach ($this->deductions()->pluck('amount') as $amount) {
            $cents += Decimal::toScaled((string) $amount, 2);
        }

        $this->deductions_amount = Decimal::fromScaled($cents, 2);
        $this->net_amount = Decimal::fromScaled(Decimal::toScaled($this->gross_amount, 2) - $cents, 2);
        $this->save();
    }

    /**
     * @return BelongsTo<Carrier, $this>
     */
    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    /**
     * @return BelongsTo<Driver, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    /**
     * @return HasMany<SettlementLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(SettlementLine::class);
    }

    /**
     * @return HasMany<SettlementDeduction, $this>
     */
    public function deductions(): HasMany
    {
        return $this->hasMany(SettlementDeduction::class);
    }

    /**
     * Acarreos que hoy están ligados a este corte (ninguno si se canceló).
     *
     * @return HasMany<Haul, $this>
     */
    public function hauls(): HasMany
    {
        return $this->hasMany(Haul::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'carrier_id' => 'integer',
            'driver_id' => 'integer',
            'trips' => 'integer',
            'generated_by' => 'integer',
            'cancelled_by' => 'integer',
            'status' => SettlementStatus::class,
            'period_from' => 'immutable_date',
            'period_to' => 'immutable_date',
            'volume' => 'decimal:3',
            'gross_amount' => 'decimal:2',
            'deductions_amount' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'cancelled_at' => 'immutable_datetime',
        ];
    }
}
