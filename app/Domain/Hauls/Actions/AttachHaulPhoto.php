<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Actions;

use App\Domain\Capture\Models\Device;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Hauls\Models\HaulEvent;
use App\Domain\Hauls\Models\HaulPhoto;
use finfo;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * Guarda la foto de un acarreo (CAP-01, CAP-04).
 *
 * - Valida por contenido, no por extensión: solo JPEG, PNG o WebP reales.
 * - Nombre UUID, fuera de public/ (regla 9).
 * - Idempotente: la misma foto (mismo SHA-256) para el mismo acarreo no se
 *   duplica, así el dispositivo puede reintentar la subida.
 */
final readonly class AttachHaulPhoto
{
    public const int MAX_BYTES = 5 * 1024 * 1024;

    public const int MAX_PHOTOS = 3;

    private const array EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /**
     * @param  string  $bytes  Contenido del archivo.
     * @return array{photo: HaulPhoto, created: bool}
     *
     * @throws InvalidArgumentException Si no es una imagen válida, pesa demasiado o el acarreo ya tiene el máximo de fotos.
     */
    public function handle(Device $device, Haul $haul, string $bytes): array
    {
        $size = strlen($bytes);

        if ($size === 0 || $size > self::MAX_BYTES) {
            throw new InvalidArgumentException('La foto debe pesar como máximo 5 MB.');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);

        if (! is_string($mime) || ! isset(self::EXTENSIONS[$mime]) || @getimagesizefromstring($bytes) === false) {
            throw new InvalidArgumentException('El archivo no es una imagen JPEG, PNG o WebP válida.');
        }

        $sha256 = hash('sha256', $bytes);
        $existing = $haul->photos()->where('sha256', $sha256)->first();

        if ($existing !== null) {
            return ['photo' => $existing, 'created' => false];
        }

        if ($haul->photos()->count() >= self::MAX_PHOTOS) {
            throw new InvalidArgumentException('El acarreo ya tiene '.self::MAX_PHOTOS.' fotos.');
        }

        $path = sprintf('hauls/%d/%s/%s.%s', $haul->tenant_id, $haul->occurred_at->format('Y/m'), Str::uuid7(), self::EXTENSIONS[$mime]);
        Storage::disk(HaulPhoto::DISK)->put($path, $bytes);

        try {
            $photo = DB::transaction(function () use ($device, $haul, $path, $sha256, $size, $mime): HaulPhoto {
                $photo = new HaulPhoto;
                $photo->forceFill([
                    'haul_id' => $haul->id,
                    'path' => $path,
                    'sha256' => $sha256,
                    'size' => $size,
                    'mime' => $mime,
                ])->save();

                (new HaulEvent)->forceFill([
                    'haul_id' => $haul->id,
                    'action' => HaulEvent::PHOTO_ADDED,
                    'after' => ['photo_id' => $photo->id, 'sha256' => $sha256],
                    'user_id' => $device->user_id,
                    'device_id' => $device->id,
                ])->save();

                return $photo;
            });
        } catch (Throwable $exception) {
            Storage::disk(HaulPhoto::DISK)->delete($path);

            // La misma foto llegó dos veces al mismo tiempo: gana la primera.
            $winner = $exception instanceof UniqueConstraintViolationException
                ? $haul->photos()->where('sha256', $sha256)->first()
                : null;

            if ($winner === null) {
                throw $exception;
            }

            return ['photo' => $winner, 'created' => false];
        }

        return ['photo' => $photo, 'created' => true];
    }
}
