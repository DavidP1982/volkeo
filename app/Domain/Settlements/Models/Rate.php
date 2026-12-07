<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Models;

use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\HaulRoute;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Settlements\Enums\RateUnit;
use App\Support\Tenancy\BelongsToTenant;
use Carbon\CarbonImmutable;
use Database\Factories\RateFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tarifa de acarreo (COR-01).
 *
 * Ruta, sitio, transportista y material son opcionales: nulo significa
 * "cualquiera". Las fechas de vigencia son días en la zona horaria del
 * cliente; valid_to nulo significa "sin fin".
 *
 * @property int $id
 * @property int $tenant_id
 * @property int|null $route_id
 * @property int|null $site_id
 * @property int|null $carrier_id
 * @property int|null $material_id
 * @property RateUnit $unit
 * @property string $price Precio por unidad, en pesos.
 * @property CarbonImmutable $valid_from
 * @property CarbonImmutable|null $valid_to
 * @property string|null $notes
 * @property bool $is_active
 * @property-read HaulRoute|null $route
 * @property-read Site|null $site
 * @property-read Carrier|null $carrier
 * @property-read Material|null $material
 */
#[UseFactory(RateFactory::class)]
class Rate extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<RateFactory> */
    use HasFactory;

    /** Dimensiones de la tarifa, en orden de prioridad al elegir la más específica. */
    public const array DIMENSIONS = ['route_id', 'carrier_id', 'material_id', 'site_id'];

    protected $fillable = [
        'route_id', 'site_id', 'carrier_id', 'material_id',
        'unit', 'price', 'valid_from', 'valid_to', 'notes', 'is_active',
    ];

    /**
     * @return BelongsTo<HaulRoute, $this>
     */
    public function route(): BelongsTo
    {
        return $this->belongsTo(HaulRoute::class, 'route_id');
    }

    /**
     * @return BelongsTo<Site, $this>
     */
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * @return BelongsTo<Carrier, $this>
     */
    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    /**
     * @return BelongsTo<Material, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    /**
     * Qué tan específica es: la ruta pesa más que el transportista, éste más
     * que el material y éste más que el sitio. Sirve para desempatar.
     */
    public function specificity(): int
    {
        $score = 0;
        foreach (array_reverse(self::DIMENSIONS) as $bit => $column) {
            if ($this->getAttribute($column) !== null) {
                $score += 1 << $bit;
            }
        }

        return $score;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit' => RateUnit::class,
            'price' => 'decimal:2',
            'valid_from' => 'immutable_date',
            'valid_to' => 'immutable_date',
            'is_active' => 'boolean',
        ];
    }
}
