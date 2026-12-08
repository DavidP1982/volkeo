<?php

declare(strict_types=1);

namespace App\Domain\Tenants\Support;

use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Site;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Identity\Models\UserInvitation;
use App\Domain\Settlements\Models\Rate;
use App\Models\User;
use App\Support\Tenancy\TenantContext;

/**
 * Primeros pasos de un cliente nuevo (alta guiada, COM-01).
 *
 * Lista lo mínimo para operar y si ya está hecho. El panel la muestra al
 * administrador mientras falte algún paso.
 */
final readonly class OnboardingSteps
{
    public function __construct(private TenantContext $context) {}

    /**
     * Pasos del cliente activo, en orden.
     *
     * @return list<array{label: string, help: string, route: string, done: bool}>
     */
    public function all(): array
    {
        $tenantId = $this->context->id();
        $hasTeam = User::query()->where('tenant_id', $tenantId)->count() > 1
            || UserInvitation::query()->where('tenant_id', $tenantId)->exists();

        return [
            ['label' => 'Da de alta tu primer sitio', 'help' => 'La obra, banco o tiro donde se registran los acarreos.', 'route' => route('catalogs.sites.create'), 'done' => Site::query()->exists()],
            ['label' => 'Agrega tus materiales', 'help' => 'Con su densidad si los cobras por tonelada.', 'route' => route('catalogs.materials.create'), 'done' => Material::query()->exists()],
            ['label' => 'Registra tus camiones', 'help' => 'Uno por uno o desde Excel, con su transportista.', 'route' => route('catalogs.import.create'), 'done' => Truck::query()->exists()],
            ['label' => 'Define tus tarifas', 'help' => 'Para calcular el importe de cada acarreo y los cortes.', 'route' => route('rates.create'), 'done' => Rate::query()->exists()],
            ['label' => 'Invita a tu checador', 'help' => 'Captura los acarreos con su celular.', 'route' => route('users.create'), 'done' => $hasTeam],
            ['label' => 'Registra tu primer acarreo', 'help' => 'Abre la app del checador y escanea el QR de un camión.', 'route' => route('checker'), 'done' => Haul::query()->exists()],
        ];
    }

    /**
     * Indica si ya completó todos los pasos.
     */
    public function completed(): bool
    {
        foreach ($this->all() as $step) {
            if (! $step['done']) {
                return false;
            }
        }

        return true;
    }
}
