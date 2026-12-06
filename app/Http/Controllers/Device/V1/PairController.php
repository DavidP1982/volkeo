<?php

declare(strict_types=1);

namespace App\Http\Controllers\Device\V1;

use App\Domain\Capture\Actions\PairDevice;
use App\Domain\Capture\Support\DeviceDirectory;
use App\Domain\Capture\Support\DeviceSignature;
use App\Domain\Tenants\Models\Tenant;
use App\Http\Controllers\Controller;
use App\Http\Requests\Device\PairRequest;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;

/**
 * POST /api/device/v1/pair: canjea el código de vinculación por el
 * identificador y la llave del dispositivo (CAP-05).
 */
final class PairController extends Controller
{
    public function __invoke(PairRequest $request, DeviceDirectory $directory, TenantContext $context, PairDevice $pair): JsonResponse
    {
        $code = $request->string('code')->toString();
        $tenantId = $directory->tenantIdForPairingCode($code);
        $tenant = $tenantId === null ? null : Tenant::query()->find($tenantId);

        if ($tenant === null) {
            return $this->invalidCode();
        }

        $result = $context->run(
            $tenant,
            fn (): ?array => $pair->handle($code, $request->validated('app_version')),
        );

        if ($result === null) {
            return $this->invalidCode();
        }

        $device = $result['device'];

        return new JsonResponse([
            'device_id' => $device->uuid,
            'key' => $result['key'],
            'name' => $device->name,
            'type' => $device->type->value,
            'site' => ['id' => $device->site_id, 'name' => $device->site->name],
            'tenant' => ['name' => $tenant->name, 'timezone' => $tenant->timezone],
            'max_clock_skew' => DeviceSignature::MAX_CLOCK_SKEW,
            'server_time' => now()->utc()->toIso8601String(),
        ], 201);
    }

    private function invalidCode(): JsonResponse
    {
        return new JsonResponse(['message' => 'El código no es válido o ya venció. Genera uno nuevo en el panel.'], 422);
    }
}
