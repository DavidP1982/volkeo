<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Support;

use App\Domain\Billing\Actions\ChargeHaulCredit;
use App\Domain\Capture\Models\Device;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Hauls\Models\HaulEvent;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Guarda un acarreo nuevo con su renglón "created" en el historial.
 *
 * Si otro envío del mismo client_uuid llegó un instante antes, devuelve ese
 * (la restricción única de la base decide quién gana). Si el acarreo rebasa
 * lo incluido en el plan, descuenta un crédito en la misma transacción (COM-03).
 */
final readonly class HaulRecorder
{
    public function __construct(
        private ChargeHaulCredit $charge,
        private TenantContext $context,
    ) {}

    /**
     * @throws RuntimeException Si falla por un duplicado que después no se encuentra.
     */
    public function record(Haul $haul, Device $device): CaptureOutcome
    {
        try {
            DB::transaction(function () use ($haul, $device): void {
                $haul->save();

                (new HaulEvent)->forceFill([
                    'haul_id' => $haul->id,
                    'action' => HaulEvent::CREATED,
                    'after' => $haul->only([
                        'occurred_at', 'site_id', 'route_id', 'truck_id', 'truck_tag', 'carrier_id', 'driver_id',
                        'material_id', 'direction', 'capacity', 'fill_percentage', 'volume',
                        'latitude', 'longitude', 'inside_geofence', 'flags',
                    ]),
                    'user_id' => $device->user_id,
                    'device_id' => $device->id,
                ])->save();

                $tenant = $this->context->get();

                if ($tenant !== null) {
                    $this->charge->handle($tenant, $haul);
                }
            });
        } catch (UniqueConstraintViolationException) {
            $existing = Haul::query()->where('client_uuid', $haul->client_uuid)->first();

            if ($existing === null) {
                throw new RuntimeException('No se pudo registrar el acarreo '.$haul->client_uuid);
            }

            return CaptureOutcome::duplicate($existing);
        }

        return CaptureOutcome::created($haul);
    }
}
