<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalogs\Models\Driver;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Choferes de prueba. Créalos dentro de un cliente activo (TenantContext::run).
 *
 * @extends Factory<Driver>
 */
class DriverFactory extends Factory
{
    protected $model = Driver::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => fake()->numerify('33########'),
            'is_active' => true,
        ];
    }
}
