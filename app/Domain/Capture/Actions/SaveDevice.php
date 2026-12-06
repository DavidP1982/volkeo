<?php

declare(strict_types=1);

namespace App\Domain\Capture\Actions;

use App\Domain\Capture\Models\Device;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Da de alta o edita un dispositivo del cliente activo (CAP-05).
 *
 * Un dispositivo nuevo queda "por vincular": para usarlo hay que generarle
 * un código con IssuePairingCode y canjearlo desde el equipo.
 */
final readonly class SaveDevice
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  User  $actor  Quien hace el cambio, para la bitácora.
     * @param  array<string, mixed>  $data  Datos ya validados por el Form Request.
     * @param  Device|null  $device  Registro a actualizar; nulo para crear uno nuevo.
     */
    public function handle(User $actor, array $data, ?Device $device = null): Device
    {
        return DB::transaction(function () use ($actor, $data, $device): Device {
            $creating = $device === null;
            $device ??= new Device;
            $device->fill($data)->save();

            $this->audit->record(
                event: $creating ? 'device_created' : 'device_updated',
                description: ($creating ? 'Dio de alta ' : 'Actualizó ').'el dispositivo "'.$device->name.'"',
                causer: $actor,
                subject: $device,
                properties: ['fields' => array_keys($creating ? $data : $device->getChanges())],
                log: AuditLogger::DEVICES,
            );

            return $device;
        });
    }
}
