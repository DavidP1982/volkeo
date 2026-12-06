<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalogs\Enums\SiteType;
use App\Domain\Catalogs\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Sitios de prueba. Créalos dentro de un cliente activo (TenantContext::run).
 *
 * @extends Factory<Site>
 */
class SiteFactory extends Factory
{
    protected $model = Site::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => fake()->randomElement(SiteType::cases()),
            'geofence' => null,
            'name' => 'Sitio '.fake()->unique()->city(),
            'city' => fake()->city(),
            'state' => 'Jalisco',
            'is_active' => true,
        ];
    }
}
