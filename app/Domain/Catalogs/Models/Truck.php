<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Models;

use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\TruckFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Camión (CAT-03). Se identifica en campo por su QR firmado (CAT-04),
 * por su tag RFID en el arco o por su placa.
 *
 * La capacidad es en m³. El ajuste corrige la capacidad nominal (por
 * ejemplo, -0.50 si la caja no se llena completa); la capacidad efectiva
 * es la suma de ambas.
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $economic_number
 * @property string $plate
 * @property string $capacity
 * @property string|null $capacity_adjustment
 * @property string|null $tag
 * @property int $qr_version
 * @property string|null $photo_path
 * @property int|null $carrier_id
 * @property int|null $driver_id
 * @property int|null $material_id
 * @property bool $is_active
 * @property-read Carrier|null $carrier
 * @property-read Driver|null $driver
 * @property-read Material|null $material
 */
#[UseFactory(TruckFactory::class)]
class Truck extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<TruckFactory> */
    use HasFactory;

    /** Disco privado de las fotos: fuera de public/ (regla 9). */
    public const string PHOTO_DISK = 'local';

    /** Un camión nuevo empieza con el QR versión 1 (igual que el default de la tabla). */
    protected $attributes = ['qr_version' => 1];

    protected $fillable = [
        'economic_number', 'plate', 'capacity', 'capacity_adjustment', 'tag',
        'carrier_id', 'driver_id', 'material_id', 'is_active',
    ];

    /**
     * @return BelongsTo<Carrier, $this>
     */
    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    /**
     * Chofer habitual.
     *
     * @return BelongsTo<Driver, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * Material habitual.
     *
     * @return BelongsTo<Material, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    /**
     * Solo camiones activos.
     *
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Capacidad efectiva en m³ (capacidad + ajuste), como texto decimal.
     */
    public function effectiveCapacity(): string
    {
        $cents = (int) round(((float) $this->capacity) * 100) + (int) round(((float) ($this->capacity_adjustment ?? 0)) * 100);

        return number_format($cents / 100, 2, '.', '');
    }

    /**
     * URL temporal de la foto (5 minutos), o nulo si no tiene.
     */
    public function photoUrl(): ?string
    {
        if ($this->photo_path === null) {
            return null;
        }

        return Storage::disk(self::PHOTO_DISK)->temporaryUrl($this->photo_path, now()->addMinutes(5));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capacity' => 'decimal:2',
            'capacity_adjustment' => 'decimal:2',
            'qr_version' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
