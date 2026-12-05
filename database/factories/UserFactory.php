<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Identity\Authorization\DefaultRole;
use App\Domain\Identity\Authorization\PlatformRole;
use App\Domain\Tenants\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'tenant_id' => Tenant::factory(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Usuario de plataforma (MASTER o soporte), sin cliente.
     */
    public function platform(): static
    {
        return $this->state(fn (): array => [
            'tenant_id' => null,
            'platform_role' => PlatformRole::Master,
        ]);
    }

    /**
     * Usuario de un cliente específico.
     */
    public function forTenant(Tenant $tenant): static
    {
        return $this->state(fn (): array => ['tenant_id' => $tenant->id]);
    }

    /**
     * Usuario con un rol precargado de su cliente.
     */
    public function withRole(DefaultRole $role): static
    {
        return $this->afterCreating(function (User $user) use ($role): void {
            $user->assignTenantRole($role);
        });
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
