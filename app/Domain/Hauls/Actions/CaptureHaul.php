<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Actions;

use App\Domain\Capture\Models\Device;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Catalogs\Support\TruckQrCode;
use App\Domain\Hauls\Enums\HaulDirection;
use App\Domain\Hauls\Enums\HaulFlag;
use App\Domain\Hauls\Enums\HaulSource;
use App\Domain\Hauls\Enums\HaulStatus;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Hauls\Models\HaulEvent;
use App\Domain\Hauls\Support\CaptureOutcome;
use App\Domain\Hauls\Support\Volume;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Registra un acarreo capturado con la app del checador (CAP-01, 02, 03).
 *
 * - Idempotente: si ya existe un acarreo con ese client_uuid devuelve el
 *   existente sin cambiarlo (regla 7). Así el celular puede reenviar su cola
 *   sin miedo a duplicar después de perder la señal.
 * - El camión sale del QR firmado (CAT-04). Si el QR no se pudo leer, el
 *   checador puede elegirlo de la lista y el acarreo queda marcado.
 * - Revisa la ubicación contra la geocerca del sitio del dispositivo y
 *   marca el acarreo si cae fuera o llega sin ubicación (CAP-03). No lo rechaza:
 *   la decisión es del residente (ACA-03).
 * - Copia camión, transportista, chofer y capacidad, y calcula el volumen.
 *
 * Debe ejecutarse con el cliente del dispositivo activo. Cada acarreo se
 * valida por separado para que uno con error no detenga al resto de la cola.
 */
final readonly class CaptureHaul
{
    /** Días hacia atrás que se aceptan (un celular puede pasar días sin señal). */
    public const int MAX_AGE_DAYS = 30;

    public function __construct(private TruckQrCode $qr) {}

    /**
     * @param  Device  $device  Dispositivo que firmó la petición.
     * @param  array<mixed>  $input  Un acarreo tal como lo mandó el dispositivo.
     */
    public function handle(Device $device, array $input): CaptureOutcome
    {
        $clientUuid = is_string($input['client_uuid'] ?? null) ? strtolower($input['client_uuid']) : null;

        if ($clientUuid !== null && ($existing = $this->find($clientUuid)) !== null) {
            return CaptureOutcome::duplicate($existing);
        }

        $validator = Validator::make($input, $this->rules($device));

        if ($validator->fails()) {
            /** @var array<string, list<string>> $errors */
            $errors = $validator->errors()->toArray();

            return CaptureOutcome::invalid($clientUuid, $errors);
        }

        /** @var array<string, mixed> $data */
        $data = $validator->validated();
        $flags = [];

        $truck = $this->resolveTruck($data, $flags);

        if ($truck === null) {
            return CaptureOutcome::invalid($clientUuid, ['qr' => ['El QR no es válido, es de otro cliente o fue reemplazado. Elige el camión de la lista.']]);
        }

        if (! $truck->is_active) {
            return CaptureOutcome::invalid($clientUuid, ['truck_id' => ['El camión '.$truck->economic_number.' está inactivo.']]);
        }

        $haul = $this->build($device, (string) $clientUuid, $data, $truck, $flags);

        try {
            DB::transaction(function () use ($haul, $device): void {
                $haul->save();

                $event = new HaulEvent;
                $event->forceFill([
                    'haul_id' => $haul->id,
                    'action' => HaulEvent::CREATED,
                    'after' => $haul->only([
                        'occurred_at', 'site_id', 'route_id', 'truck_id', 'carrier_id', 'driver_id',
                        'material_id', 'direction', 'capacity', 'fill_percentage', 'volume',
                        'latitude', 'longitude', 'inside_geofence', 'flags',
                    ]),
                    'user_id' => $device->user_id,
                    'device_id' => $device->id,
                ])->save();
            });
        } catch (UniqueConstraintViolationException) {
            // Dos envíos simultáneos del mismo acarreo: gana el primero.
            $existing = $this->find((string) $clientUuid);

            if ($existing !== null) {
                return CaptureOutcome::duplicate($existing);
            }

            throw new RuntimeException('No se pudo registrar el acarreo '.$clientUuid);
        }

        return CaptureOutcome::created($haul);
    }

    private function find(string $clientUuid): ?Haul
    {
        return Haul::query()->where('client_uuid', $clientUuid)->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(Device $device): array
    {
        $tenantId = $device->tenant_id;

        return [
            'client_uuid' => ['required', 'uuid'],
            'occurred_at' => [
                'required', 'date',
                'after_or_equal:'.now()->subDays(self::MAX_AGE_DAYS)->toIso8601String(),
                'before_or_equal:'.now()->addMinutes(5)->toIso8601String(),
            ],
            'qr' => ['required_without:truck_id', 'nullable', 'string', 'max:200'],
            'truck_id' => ['required_without:qr', 'nullable', 'integer', Rule::exists('trucks', 'id')->where('tenant_id', $tenantId)],
            'material_id' => ['required', 'integer', Rule::exists('materials', 'id')->where('tenant_id', $tenantId)->where('is_active', true)],
            'route_id' => [
                'nullable', 'integer',
                Rule::exists('routes', 'id')->where('tenant_id', $tenantId)->where(
                    fn ($query) => $query->where('origin_site_id', $device->site_id)->orWhere('destination_site_id', $device->site_id),
                ),
            ],
            'fill_percentage' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:100'],
            'direction' => ['nullable', Rule::enum(HaulDirection::class)],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Camión del QR o, si no hay QR, el que se eligió a mano (con marca).
     *
     * @param  array<string, mixed>  $data
     * @param  list<string>  $flags
     */
    private function resolveTruck(array $data, array &$flags): ?Truck
    {
        if (is_string($data['qr'] ?? null) && $data['qr'] !== '') {
            $parsed = $this->qr->parse($data['qr']);

            if ($parsed === null) {
                return null;
            }

            $truck = Truck::query()->find($parsed['truck_id']);

            return $truck !== null && $truck->tenant_id === $parsed['tenant_id'] && $truck->qr_version === $parsed['version']
                ? $truck
                : null;
        }

        $flags[] = HaulFlag::ManualTruck->value;

        return Truck::query()->find((int) $data['truck_id']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $flags
     */
    private function build(Device $device, string $clientUuid, array $data, Truck $truck, array $flags): Haul
    {
        $site = $device->site;
        $latitude = isset($data['latitude']) ? (float) $data['latitude'] : null;
        $longitude = isset($data['longitude']) ? (float) $data['longitude'] : null;
        $inside = null;

        if ($latitude === null || $longitude === null) {
            $flags[] = HaulFlag::NoLocation->value;
        } else {
            $inside = $site->containsPoint($latitude, $longitude);

            if ($inside === false) {
                $flags[] = HaulFlag::OutsideGeofence->value;
            }
        }

        $capacity = $truck->effectiveCapacity();
        $fill = number_format((float) $data['fill_percentage'], 2, '.', '');

        $haul = new Haul;
        $haul->forceFill([
            'client_uuid' => $clientUuid,
            'occurred_at' => CarbonImmutable::parse((string) $data['occurred_at'])->utc(),
            'source' => HaulSource::App,
            'site_id' => $site->id,
            'route_id' => $data['route_id'] ?? null,
            'truck_id' => $truck->id,
            'carrier_id' => $truck->carrier_id,
            'driver_id' => $truck->driver_id,
            'material_id' => $data['material_id'],
            'direction' => $data['direction'] ?? null,
            'capacity' => $capacity,
            'fill_percentage' => $fill,
            'volume' => Volume::of($capacity, $fill),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'location_accuracy' => $data['accuracy'] ?? null,
            'inside_geofence' => $inside,
            'flags' => $flags === [] ? null : array_values(array_unique($flags)),
            'notes' => $data['notes'] ?? null,
            'device_id' => $device->id,
            'user_id' => $device->user_id,
            'status' => HaulStatus::Pending,
        ]);

        return $haul;
    }
}
