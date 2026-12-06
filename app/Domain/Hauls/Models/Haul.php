<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Models;

use App\Domain\Capture\Models\Device;
use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Driver;
use App\Domain\Catalogs\Models\HaulRoute;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Hauls\Enums\HaulDirection;
use App\Domain\Hauls\Enums\HaulFlag;
use App\Domain\Hauls\Enums\HaulSource;
use App\Domain\Hauls\Enums\HaulStatus;
use App\Models\User;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Database\Factories\HaulFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Acarreo: un viaje de un camión registrado en un punto de control.
 *
 * Inmutable (regla 6 de CLAUDE.md): nunca se borra, y todo cambio posterior
 * a su registro se hace con una Action que deja el antes y el después en
 * haul_events. Camión, transportista, chofer y capacidad se copian al
 * registrar para que un cambio de catálogo no altere viajes pasados.
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $client_uuid Generado por el dispositivo; evita duplicados.
 * @property CarbonImmutable $occurred_at Momento del paso, en UTC.
 * @property HaulSource $source
 * @property int $site_id
 * @property int|null $route_id
 * @property int|null $truck_id Nulo si el arco leyó un tag desconocido.
 * @property string|null $truck_tag Tag leído por el arco.
 * @property int|null $carrier_id
 * @property int|null $driver_id
 * @property int|null $material_id
 * @property HaulDirection|null $direction
 * @property string|null $capacity Capacidad efectiva del camión al registrar (m³).
 * @property string $fill_percentage
 * @property string|null $volume capacity × fill_percentage / 100.
 * @property string|null $latitude
 * @property string|null $longitude
 * @property int|null $location_accuracy Precisión del GPS en metros.
 * @property bool|null $inside_geofence Nulo si no hay ubicación o el sitio no tiene geocerca.
 * @property list<string>|null $flags Valores de HaulFlag.
 * @property string|null $notes
 * @property int|null $device_id
 * @property int|null $user_id Checador que capturó.
 * @property HaulStatus $status
 * @property int|null $settlement_id
 * @property CarbonImmutable $created_at Momento en que llegó al servidor.
 * @property CarbonImmutable $updated_at
 * @property-read Site $site
 * @property-read Truck|null $truck
 * @property-read Material|null $material
 */
#[UseFactory(HaulFactory::class)]
class Haul extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<HaulFactory> */
    use HasFactory;

    /** Nada se asigna en masa: las Actions fijan cada campo de forma explícita. */
    protected $guarded = ['*'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'pending'];

    protected static function booted(): void
    {
        static::deleting(function (): never {
            throw new LogicException('Los acarreos no se borran: se rechazan con motivo (regla 6).');
        });
    }

    /**
     * Indica si el acarreo tiene la señal $flag.
     */
    public function hasFlag(HaulFlag $flag): bool
    {
        return in_array($flag->value, $this->flags ?? [], true);
    }

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return BelongsTo<HaulRoute, $this>
     */
    public function route(): BelongsTo
    {
        return $this->belongsTo(HaulRoute::class, 'route_id');
    }

    /**
     * @return BelongsTo<Truck, $this>
     */
    public function truck(): BelongsTo
    {
        return $this->belongsTo(Truck::class);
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
     * @return BelongsTo<Material, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    /**
     * @return BelongsTo<Device, $this>
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<HaulPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(HaulPhoto::class);
    }

    /**
     * Historial del acarreo, del más antiguo al más reciente.
     *
     * @return HasMany<HaulEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(HaulEvent::class)->orderBy('id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'immutable_datetime',
            'source' => HaulSource::class,
            'direction' => HaulDirection::class,
            'status' => HaulStatus::class,
            'capacity' => 'decimal:2',
            'fill_percentage' => 'decimal:2',
            'volume' => 'decimal:2',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'inside_geofence' => 'boolean',
            'flags' => 'array',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
