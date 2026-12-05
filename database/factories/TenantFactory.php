<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Tenants\Enums\TenantStatus;
use App\Domain\Tenants\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'legal_name' => fake()->company().' S.A. de C.V.',
            'timezone' => 'America/Mexico_City',
            'status' => TenantStatus::Active,
        ];
    }

    /**
     * Cliente en prueba gratuita de 14 días.
     */
    public function trial(): static
    {
        return $this->state(fn (): array => [
            'status' => TenantStatus::Trial,
            'trial_ends_at' => now()->addDays(14),
        ]);
    }

    /**
     * Cliente suspendido.
     */
    public function suspended(): static
    {
        return $this->state(fn (): array => ['status' => TenantStatus::Suspended]);
    }
}
