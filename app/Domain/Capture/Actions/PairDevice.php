<?php

declare(strict_types=1);

namespace App\Domain\Capture\Actions;

use App\Domain\Capture\Enums\DeviceStatus;
use App\Domain\Capture\Models\Device;
use App\Domain\Capture\Support\PairingCode;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Canjea un código de vinculación por la llave del dispositivo (CAP-05).
 *
 * Debe ejecutarse con el cliente del dispositivo ya activo. El código se
 * borra al usarse, así que solo sirve una vez.
 */
final readonly class PairDevice
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  string  $code  Código tal como lo tecleó la persona.
     * @param  string|null  $appVersion  Versión del software del dispositivo.
     * @return array{device: Device, key: string}|null La llave en claro (solo existe aquí) o null si el código no sirve.
     */
    public function handle(string $code, ?string $appVersion = null): ?array
    {
        return DB::transaction(function () use ($code, $appVersion): ?array {
            $device = Device::query()
                ->where('pairing_code_hash', PairingCode::hash($code))
                ->lockForUpdate()
                ->first();

            if ($device === null || ! $device->hasValidPairingCode()) {
                return null;
            }

            $key = bin2hex(random_bytes(32));

            $device->status = DeviceStatus::Active;
            $device->secret = $key;
            $device->pairing_code_hash = null;
            $device->pairing_expires_at = null;
            $device->paired_at = now()->toImmutable();
            $device->last_seen_at = now()->toImmutable();
            $device->app_version = $appVersion;
            $device->save();

            $this->audit->record(
                event: 'device_paired',
                description: 'Se vinculó el dispositivo "'.$device->name.'"',
                subject: $device,
                log: AuditLogger::DEVICES,
            );

            // Se carga aquí, con el cliente activo: fuera de él el global scope no la encuentra.
            $device->load('site');

            return ['device' => $device, 'key' => $key];
        });
    }
}
