<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Capture\Enums\DeviceStatus;
use App\Domain\Capture\Enums\DeviceType;
use App\Domain\Capture\Models\Device;
use App\Domain\Catalogs\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Dispositivos de prueba. Créalos dentro de un cliente activo (TenantContext::run).
 *
 * @extends Factory<Device>
 */
class DeviceFactory extends Factory
{
    protected $model = Device::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => DeviceType::App,
            'name' => 'Celular '.fake()->unique()->numberBetween(1, 9999),
            'site_id' => Site::factory(),
        ];
    }

    /**
     * Dispositivo ya vinculado, con la llave $secret.
     */
    public function active(string $secret = 'llave-de-prueba'): static
    {
        return $this->state(fn (): array => [
            'status' => DeviceStatus::Active,
            'secret' => $secret,
            'paired_at' => now(),
        ]);
    }

    /**
     * Arco o poste autónomo.
     */
    public function arch(): static
    {
        return $this->state(fn (): array => [
            'type' => DeviceType::Arch,
            'name' => 'Arco '.Str::upper(fake()->unique()->lexify('???')),
        ]);
    }
}
