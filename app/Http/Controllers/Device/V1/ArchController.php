<?php

declare(strict_types=1);

namespace App\Http\Controllers\Device\V1;

use App\Domain\Capture\Enums\DeviceType;
use App\Domain\Hauls\Actions\AttachHaulPhoto;
use App\Domain\Hauls\Actions\CaptureArchHaul;
use App\Domain\Hauls\Support\CaptureOutcome;
use App\Http\Requests\Device\ArchHaulRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

/**
 * POST /api/device/v1/arco: registro desde el arco o poste autónomo (CAP-04).
 *
 * Responde 201 registrado, 200 ya registrado, 401 firma inválida y 422
 * datos inválidos, como acordó la fase 0.
 */
final class ArchController extends DeviceApiController
{
    public function __invoke(ArchHaulRequest $request, CaptureArchHaul $capture, AttachHaulPhoto $attach): JsonResponse
    {
        $device = $this->device($request);

        if ($device->type !== DeviceType::Arch) {
            return new JsonResponse(['message' => 'Este endpoint es solo para arcos. La app usa /api/device/v1/hauls.'], 403);
        }

        $outcome = $capture->handle($device, (string) $request->validated('d'));

        if ($outcome->status === CaptureOutcome::INVALID || $outcome->haul === null) {
            return new JsonResponse(['message' => 'Datos inválidos.', 'errors' => $outcome->errors], 422);
        }

        $photo = $request->file('foto');
        $photoError = null;

        if ($photo instanceof UploadedFile) {
            try {
                $attach->handle($device, $outcome->haul, (string) file_get_contents((string) $photo->getRealPath()));
            } catch (InvalidArgumentException $exception) {
                // El acarreo ya quedó registrado; solo se avisa que la foto no sirvió.
                $photoError = $exception->getMessage();
            }
        }

        return new JsonResponse(
            array_filter($outcome->toArray() + ['photo_error' => $photoError], fn (mixed $value): bool => $value !== null),
            $outcome->status === CaptureOutcome::CREATED ? 201 : 200,
        );
    }
}
