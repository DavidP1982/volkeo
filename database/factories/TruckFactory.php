<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalogs\Models\Truck;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Camiones de prueba. Créalos dentro de un cliente activo (TenantContext::run).
 *
 * @extends Factory<Truck>
 */
class TruckFactory extends Factory
{
    protected $model = Truck::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'economic_number' => 'C-'.fake()->unique()->numberBetween(100, 999),
            'plate' => strtoupper(fake()->unique()->bothify('??####?')),
            'capacity' => '14.00',
            'is_active' => true,
        ];
    }
}
