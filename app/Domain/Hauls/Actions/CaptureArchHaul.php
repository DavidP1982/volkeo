<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Actions;

use App\Domain\Capture\Models\Device;
use App\Domain\Catalogs\Models\Truck;
use App\Domain\Hauls\Enums\HaulDirection;
use App\Domain\Hauls\Enums\HaulFlag;
use App\Domain\Hauls\Enums\HaulSource;
use App\Domain\Hauls\Enums\HaulStatus;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Hauls\Support\CaptureOutcome;
use App\Domain\Hauls\Support\HaulRecorder;
use App\Domain\Hauls\Support\Volume;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Registra el paso de un camión por un arco o poste autónomo (CAP-04).
 *
 * El arco manda el campo d = "id_checador,tag,fecha_hora,sentido,porcentaje_volumen",
 * igual que en LogiObra (ver docs/dispositivos.md):
 *
 * - id_checador debe ser el identificador del arco que firma.
 * - fecha_hora ("2025-12-12 05:03:41") está en la zona horaria del cliente.
 * - sentido: ENTRADA o SALIDA.
 * - Un tag desconocido no se pierde: se registra sin camión y marcado.
 * - Un reenvío del mismo arco, tag, fecha y sentido devuelve el existente:
 *   el client_uuid se deriva de esos datos.
 */
final readonly class CaptureArchHaul
{
    public function __construct(
        private HaulRecorder $recorder,
        private TenantContext $context,
    ) {}

    public function handle(Device $device, string $data): CaptureOutcome
    {
        $fields = array_map('trim', explode(',', $data));

        if (count($fields) !== 5) {
            return CaptureOutcome::invalid(null, ['d' => ['El campo d debe tener 5 valores: id_checador,tag,fecha_hora,sentido,porcentaje_volumen.']]);
        }

        $input = array_combine(['device', 'tag', 'occurred_at', 'direction', 'fill_percentage'], $fields);
        $input['direction'] = strtoupper($input['direction']);
        $input['tag'] = strtoupper($input['tag']);

        $validator = Validator::make($input, [
            'device' => ['required', Rule::in([$device->uuid])],
            'tag' => ['required', 'string', 'max:40'],
            'occurred_at' => ['required', 'date_format:Y-m-d H:i:s'],
            'direction' => ['required', Rule::in(['ENTRADA', 'SALIDA'])],
            'fill_percentage' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
        ], [
            'device.in' => 'id_checador no coincide con el dispositivo que firma.',
        ]);

        if ($validator->fails()) {
            /** @var array<string, list<string>> $errors */
            $errors = $validator->errors()->toArray();

            return CaptureOutcome::invalid(null, $errors);
        }

        $timezone = $this->context->get()?->timezone ?? 'America/Mexico_City';
        $occurredAt = CarbonImmutable::createFromFormat('Y-m-d H:i:s', $input['occurred_at'], $timezone)?->utc();

        if ($occurredAt === null || $occurredAt->isAfter(now()->addMinutes(5)) || $occurredAt->isBefore(now()->subDays(CaptureHaul::MAX_AGE_DAYS))) {
            return CaptureOutcome::invalid(null, ['occurred_at' => ['La fecha y hora están fuera del rango aceptado. Revisa el reloj del arco.']]);
        }

        $direction = $input['direction'] === 'ENTRADA' ? HaulDirection::Entry : HaulDirection::Exit;
        $clientUuid = $this->clientUuid($device, $input['tag'], $occurredAt, $direction);
        $existing = Haul::query()->where('client_uuid', $clientUuid)->first();

        if ($existing !== null) {
            return CaptureOutcome::duplicate($existing);
        }

        $truck = Truck::query()->where('tag', $input['tag'])->first();
        $fill = number_format((float) $input['fill_percentage'], 2, '.', '');
        $capacity = $truck?->effectiveCapacity();

        $haul = new Haul;
        $haul->forceFill([
            'client_uuid' => $clientUuid,
            'occurred_at' => $occurredAt,
            'source' => HaulSource::Arch,
            'site_id' => $device->site_id,
            'truck_id' => $truck?->id,
            'truck_tag' => $input['tag'],
            'carrier_id' => $truck?->carrier_id,
            'driver_id' => $truck?->driver_id,
            'material_id' => $truck?->material_id,
            'direction' => $direction,
            'capacity' => $capacity,
            'fill_percentage' => $fill,
            'volume' => $capacity === null ? null : Volume::of($capacity, $fill),
            'flags' => $truck === null ? [HaulFlag::UnknownTag->value] : null,
            'device_id' => $device->id,
            'status' => HaulStatus::Pending,
        ]);

        return $this->recorder->record($haul, $device);
    }

    /**
     * UUID fijo para el mismo arco, tag, momento y sentido (formato v5 sobre SHA-1).
     */
    private function clientUuid(Device $device, string $tag, CarbonImmutable $occurredAt, HaulDirection $direction): string
    {
        $hash = sha1(implode('|', ['arch', $device->uuid, $tag, $occurredAt->toIso8601String(), $direction->value]));
        $hash[12] = '5';
        $hash[16] = dechex((hexdec($hash[16]) & 0x3) | 0x8);

        return sprintf('%s-%s-%s-%s-%s', substr($hash, 0, 8), substr($hash, 8, 4), substr($hash, 12, 4), substr($hash, 16, 4), substr($hash, 20, 12));
    }
}
