<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalogs\Enums\MaterialUnit;
use App\Domain\Catalogs\Models\Material;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Materiales de prueba. Créalos dentro de un cliente activo (TenantContext::run).
 *
 * @extends Factory<Material>
 */
class MaterialFactory extends Factory
{
    protected $model = Material::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Tepetate', 'Grava', 'Arena', 'Base hidráulica', 'Sub-base', 'Mineral', 'Escombro', 'Tierra vegetal']),
            'unit' => MaterialUnit::CubicMeters,
            'density' => null,
            'is_active' => true,
        ];
    }
}
