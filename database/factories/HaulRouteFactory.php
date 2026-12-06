<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalogs\Models\HaulRoute;
use App\Domain\Catalogs\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Rutas de prueba. Créalas dentro de un cliente activo (TenantContext::run).
 *
 * @extends Factory<HaulRoute>
 */
class HaulRouteFactory extends Factory
{
    protected $model = HaulRoute::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'origin_site_id' => Site::factory(),
            'destination_site_id' => Site::factory(),
            'distance_km' => '12.50',
            'is_active' => true,
        ];
    }
}
