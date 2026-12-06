<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Models;

use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\HaulRouteFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ruta de acarreo (CAT-07): un sitio de origen y uno de destino.
 *
 * Las tarifas por ruta (COR-01) se cuelgan de aquí. Se llama HaulRoute
 * para no confundirse con las rutas HTTP de Laravel; la tabla es "routes".
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $origin_site_id
 * @property int $destination_site_id
 * @property string|null $distance_km
 * @property bool $is_active
 * @property-read Site $origin
 * @property-read Site $destination
 */
#[UseFactory(HaulRouteFactory::class)]
class HaulRoute extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<HaulRouteFactory> */
    use HasFactory;

    protected $table = 'routes';

    protected $fillable = ['origin_site_id', 'destination_site_id', 'distance_km', 'is_active'];

    /**
     * @return BelongsTo<Site, $this>
     */
    public function origin(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'origin_site_id');
    }

    /**
     * @return BelongsTo<Site, $this>
     */
    public function destination(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'destination_site_id');
    }

    /**
     * Nombre legible: "Banco La Loma → Obra Centro".
     */
    public function label(): string
    {
        return $this->origin->name.' → '.$this->destination->name;
    }

    /**
     * Solo rutas activas.
     *
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'distance_km' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
