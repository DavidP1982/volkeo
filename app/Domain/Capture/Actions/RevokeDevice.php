<?php

declare(strict_types=1);

namespace App\Domain\Capture\Actions;

use App\Domain\Capture\Enums\DeviceStatus;
use App\Domain\Capture\Models\Device;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Da de baja un dispositivo de inmediato (CAP-05).
 *
 * Borra su llave y su código: la siguiente petición que firme se rechaza
 * con 401. Los acarreos que ya registró se conservan.
 */
final readonly class RevokeDevice
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  User  $actor  Quien revoca, para la bitácora.
     */
    public function handle(User $actor, Device $device): void
    {
        DB::transaction(function () use ($actor, $device): void {
            $device->status = DeviceStatus::Revoked;
            $device->secret = null;
            $device->pairing_code_hash = null;
            $device->pairing_expires_at = null;
            $device->revoked_at = now()->toImmutable();
            $device->revoked_by_id = $actor->id;
            $device->save();

            $this->audit->record(
                event: 'device_revoked',
                description: 'Revocó el dispositivo "'.$device->name.'"',
                causer: $actor,
                subject: $device,
                log: AuditLogger::DEVICES,
            );
        });
    }
}
