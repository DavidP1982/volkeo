<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Models;

use App\Domain\Catalogs\Enums\SiteType;
use App\Domain\Catalogs\Support\Geofence;
use App\Support\Tenancy\BelongsToTenant;
use Database\Factories\SiteFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Sitio del cliente (CAT-01): obra, banco, tiro, mina o quebradora.
 *
 * Es origen o destino de los acarreos. No se borra: se desactiva.
 *
 * @property int $id
 * @property int $tenant_id
 * @property SiteType $type
 * @property string $name
 * @property string|null $address
 * @property string|null $postal_code
 * @property string|null $city
 * @property string|null $state
 * @property list<array{0: float, 1: float}>|null $geofence Polígono [lat, lng] (CAT-02).
 * @property bool $is_active
 */
#[UseFactory(SiteFactory::class)]
class Site extends Model
{
    use BelongsToTenant;

    /** @use HasFactory<SiteFactory> */
    use HasFactory;

    protected $fillable = [
        'type', 'name', 'address', 'postal_code', 'city', 'state', 'geofence', 'is_active',
    ];

    /**
     * Frentes de trabajo dentro del sitio.
     *
     * @return HasMany<Face, $this>
     */
    public function faces(): HasMany
    {
        return $this->hasMany(Face::class);
    }

    /**
     * Indica si un punto GPS cae dentro de la geocerca del sitio.
     * Sin geocerca dibujada, no se puede saber: devuelve nulo.
     */
    public function containsPoint(float $lat, float $lng): ?bool
    {
        return $this->geofence === null ? null : Geofence::contains($this->geofence, $lat, $lng);
    }

    /**
     * Solo sitios activos.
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
            'type' => SiteType::class,
            'geofence' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
