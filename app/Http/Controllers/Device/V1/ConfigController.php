<?php

declare(strict_types=1);

namespace App\Http\Controllers\Device\V1;

use App\Domain\Capture\Support\DeviceSignature;
use App\Domain\Catalogs\Models\HaulRoute;
use App\Domain\Catalogs\Models\Material;
use App\Domain\Catalogs\Models\Truck;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /api/device/v1/config: lo que el dispositivo necesita para trabajar
 * sin señal (CAP-02): su sitio con geocerca, materiales, camiones y rutas activos.
 */
final class ConfigController extends DeviceApiController
{
    public function __invoke(Request $request, TenantContext $context): JsonResponse
    {
        $device = $this->device($request);
        $tenant = $context->get();
        $site = $device->site;

        $materials = Material::query()->active()->orderBy('name')->get()
            ->map(fn (Material $material): array => [
                'id' => $material->id,
                'name' => $material->name,
                'unit' => $material->unit->value,
            ])->values();

        $trucks = Truck::query()->active()->with('carrier')->orderBy('economic_number')->get()
            ->map(fn (Truck $truck): array => [
                'id' => $truck->id,
                'economic_number' => $truck->economic_number,
                'plate' => $truck->plate,
                'capacity' => $truck->effectiveCapacity(),
                'tag' => $truck->tag,
                'qr_version' => $truck->qr_version,
                'carrier' => $truck->carrier?->name,
                'material_id' => $truck->material_id,
                'driver_id' => $truck->driver_id,
            ])->values();

        $routes = HaulRoute::query()->active()
            ->where(fn ($query) => $query->where('origin_site_id', $site->id)->orWhere('destination_site_id', $site->id))
            ->with('origin', 'destination')
            ->get()
            ->map(fn (HaulRoute $route): array => ['id' => $route->id, 'label' => $route->label()])
            ->values();

        return new JsonResponse([
            'device' => [
                'id' => $device->uuid,
                'name' => $device->name,
                'type' => $device->type->value,
                'checker' => $device->user?->name,
            ],
            'tenant' => ['id' => $tenant?->id, 'name' => $tenant?->name, 'timezone' => $tenant?->timezone],
            'site' => [
                'id' => $site->id,
                'name' => $site->name,
                'type' => $site->type->value,
                'geofence' => $site->geofence,
            ],
            'materials' => $materials,
            'trucks' => $trucks,
            'routes' => $routes,
            'rules' => [
                'max_clock_skew' => DeviceSignature::MAX_CLOCK_SKEW,
                'fill_percentages' => [25, 50, 75, 100],
            ],
            'server_time' => now()->utc()->toIso8601String(),
        ]);
    }
}
