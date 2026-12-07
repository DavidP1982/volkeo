<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Catalogs\Models\Carrier;
use App\Domain\Catalogs\Models\Driver;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Liga un usuario a su transportista o a su chofer del catálogo (COR-04).
 *
 * Con eso, el usuario con rol Transportista ve los acarreos y cortes de su
 * transportista, y el usuario con rol Chofer, los suyos. Un transportista o
 * chofer tiene a lo más un usuario; ligarlo a otro reemplaza al anterior.
 * Debe correr con el cliente del usuario activo.
 */
final readonly class LinkPortalUser
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  int|null  $carrierId  Transportista del cliente activo, ya validado; nulo para quitar.
     * @param  int|null  $driverId  Chofer del cliente activo, ya validado; nulo para quitar.
     */
    public function handle(User $actor, User $member, ?int $carrierId, ?int $driverId): void
    {
        DB::transaction(function () use ($actor, $member, $carrierId, $driverId): void {
            $oldCarrier = Carrier::query()->where('user_id', $member->id)->value('id');
            $oldDriver = Driver::query()->where('user_id', $member->id)->value('id');

            Carrier::query()->where('user_id', $member->id)->update(['user_id' => null]);
            Driver::query()->where('user_id', $member->id)->update(['user_id' => null]);

            if ($carrierId !== null) {
                Carrier::query()->whereKey($carrierId)->update(['user_id' => $member->id]);
            }
            if ($driverId !== null) {
                Driver::query()->whereKey($driverId)->update(['user_id' => $member->id]);
            }

            $changes = [];
            if ($this->toInt($oldCarrier) !== $carrierId) {
                $changes['carrier'] = ['from' => $this->toInt($oldCarrier), 'to' => $carrierId];
            }
            if ($this->toInt($oldDriver) !== $driverId) {
                $changes['driver'] = ['from' => $this->toInt($oldDriver), 'to' => $driverId];
            }

            if ($changes !== []) {
                $this->audit->record(
                    event: 'user_portal_linked',
                    description: 'Cambió el transportista o chofer ligado a '.$member->email,
                    causer: $actor,
                    subject: $member,
                    properties: $changes,
                );
            }
        });
    }

    private function toInt(mixed $value): ?int
    {
        return $value === null ? null : (int) $value;
    }
}
