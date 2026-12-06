<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalogs\Models\Carrier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Transportistas de prueba. Créalos dentro de un cliente activo (TenantContext::run).
 *
 * @extends Factory<Carrier>
 */
class CarrierFactory extends Factory
{
    protected $model = Carrier::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Transportes '.fake()->unique()->lastName(),
            'contact_name' => fake()->name(),
            'phone' => fake()->numerify('33########'),
            'is_active' => true,
        ];
    }
}
