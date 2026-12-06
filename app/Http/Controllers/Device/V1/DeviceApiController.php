<?php

declare(strict_types=1);

namespace App\Http\Controllers\Device\V1;

use App\Domain\Capture\Models\Device;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * Base de los controladores de la API de dispositivos.
 */
abstract class DeviceApiController extends Controller
{
    /**
     * Dispositivo que firmó la petición (lo deja el middleware AuthenticateDevice).
     */
    protected function device(Request $request): Device
    {
        $device = $request->attributes->get('device');
        abort_unless($device instanceof Device, 401);

        return $device;
    }
}
