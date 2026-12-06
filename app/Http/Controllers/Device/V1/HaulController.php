<?php

declare(strict_types=1);

namespace App\Http\Controllers\Device\V1;

use App\Domain\Capture\Enums\DeviceType;
use App\Domain\Hauls\Actions\AttachHaulPhoto;
use App\Domain\Hauls\Actions\CaptureHaul;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Hauls\Support\CaptureOutcome;
use App\Http\Requests\Device\CaptureHaulsRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Registro de acarreos desde la app del checador (CAP-01, 02, 03).
 */
final class HaulController extends DeviceApiController
{
    /**
     * POST /api/device/v1/hauls: registra uno o varios acarreos.
     *
     * Responde 200 con un resultado por acarreo, en el mismo orden:
     * created, duplicate (ya existía, se devuelve el mismo) o invalid (con errores).
     */
    public function store(CaptureHaulsRequest $request, CaptureHaul $capture): JsonResponse
    {
        $device = $this->device($request);

        if ($device->type !== DeviceType::App) {
            return new JsonResponse(['message' => 'Los arcos registran en /api/device/v1/arco.'], 403);
        }

        $results = array_map(
            fn (array $input): array => $capture->handle($device, $input)->toArray(),
            $request->hauls(),
        );

        return new JsonResponse([
            'results' => $results,
            'created' => count(array_filter($results, fn (array $r): bool => $r['status'] === CaptureOutcome::CREATED)),
        ]);
    }

    /**
     * POST /api/device/v1/hauls/{clientUuid}/photo: sube la foto de un acarreo.
     *
     * El cuerpo es la imagen tal cual (Content-Type image/jpeg, image/png o
     * image/webp), así la firma cubre los bytes exactos. Solo el dispositivo
     * que registró el acarreo puede subirle fotos.
     */
    public function photo(Request $request, string $clientUuid, AttachHaulPhoto $attach): JsonResponse
    {
        $device = $this->device($request);
        $haul = Haul::query()
            ->where('client_uuid', strtolower($clientUuid))
            ->where('device_id', $device->id)
            ->first();

        if ($haul === null) {
            return new JsonResponse(['message' => 'No existe ese acarreo para este dispositivo. Envía primero el acarreo.'], 404);
        }

        try {
            $result = $attach->handle($device, $haul, (string) $request->getContent());
        } catch (InvalidArgumentException $exception) {
            return new JsonResponse(['message' => $exception->getMessage()], 422);
        }

        return new JsonResponse(
            ['client_uuid' => $haul->client_uuid, 'photo_id' => $result['photo']->id, 'status' => $result['created'] ? 'created' : 'duplicate'],
            $result['created'] ? 201 : 200,
        );
    }
}
