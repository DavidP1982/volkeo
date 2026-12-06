<?php

declare(strict_types=1);

namespace App\Domain\Capture\Actions;

use App\Domain\Capture\Enums\DeviceStatus;
use App\Domain\Capture\Models\Device;
use App\Domain\Capture\Support\PairingCode;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Genera un código de vinculación para un dispositivo (CAP-05).
 *
 * Si el dispositivo ya estaba vinculado, su llave se anula en ese momento:
 * sirve para cambiar un celular perdido o reinstalar un arco. También
 * reactiva un dispositivo revocado, que deberá vincularse de nuevo.
 */
final readonly class IssuePairingCode
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  User  $actor  Quien genera el código, para la bitácora.
     * @return string El código en claro. Solo existe aquí: en la base se guarda su huella.
     */
    public function handle(User $actor, Device $device): string
    {
        return DB::transaction(function () use ($actor, $device): string {
            $code = PairingCode::generate();
            $wasActive = $device->status === DeviceStatus::Active;

            $device->status = DeviceStatus::Pending;
            $device->secret = null;
            $device->pairing_code_hash = PairingCode::hash($code);
            $device->pairing_expires_at = now()->addHours(PairingCode::VALID_HOURS)->toImmutable();
            $device->revoked_at = null;
            $device->revoked_by_id = null;
            $device->save();

            $this->audit->record(
                event: 'device_pairing_code_issued',
                description: 'Generó un código de vinculación para "'.$device->name.'"'
                    .($wasActive ? ' y anuló su llave anterior' : ''),
                causer: $actor,
                subject: $device,
                log: AuditLogger::DEVICES,
            );

            return $code;
        });
    }
}
