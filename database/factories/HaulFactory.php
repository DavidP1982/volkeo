<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Hauls\Enums\HaulSource;
use App\Domain\Hauls\Enums\HaulStatus;
use App\Domain\Hauls\Models\Haul;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Acarreos de prueba. Créalos dentro de un cliente activo (TenantContext::run).
 *
 * @extends Factory<Haul>
 */
class HaulFactory extends Factory
{
    protected $model = Haul::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'client_uuid' => (string) Str::uuid(),
            'occurred_at' => now()->subHour(),
            'source' => HaulSource::App,
            'site_id' => Site::factory(),
            'truck_id' => Truck::factory(),
            'material_id' => Material::factory(),
            'capacity' => '14.00',
            'fill_percentage' => '100.00',
            'volume' => '14.00',
            'status' => HaulStatus::Pending,
        ];
    }
}
