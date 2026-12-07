<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Settlements\Enums\RateUnit;
use App\Domain\Settlements\Models\Rate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Tarifa general por m³ vigente desde hace un año, sin fin.
 *
 * @extends Factory<Rate>
 */
class RateFactory extends Factory
{
    protected $model = Rate::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'unit' => RateUnit::CubicMeter,
            'price' => '85.00',
            'valid_from' => now()->subYear()->toDateString(),
            'valid_to' => null,
            'is_active' => true,
        ];
    }
}
