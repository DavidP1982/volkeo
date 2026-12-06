<?php

declare(strict_types=1);

namespace App\Http\Controllers\Device\V1;

use App\Http\Requests\Device\HeartbeatRequest;
use Illuminate\Http\JsonResponse;

/**
 * POST /api/device/v1/heartbeat: el dispositivo avisa que está en línea y
 * qué versión usa. El último contacto ya lo registra el middleware.
 */
final class HeartbeatController extends DeviceApiController
{
    public function __invoke(HeartbeatRequest $request): JsonResponse
    {
        $device = $this->device($request);
        $version = $request->validated('app_version');

        if (is_string($version) && $version !== $device->app_version) {
            $device->app_version = $version;
            $device->saveQuietly();
        }

        return new JsonResponse(['server_time' => now()->utc()->toIso8601String()]);
    }
}
