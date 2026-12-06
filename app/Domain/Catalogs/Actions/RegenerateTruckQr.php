<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Actions;

use App\Domain\Catalogs\Models\Truck;
use App\Models\User;
use App\Support\Audit\AuditLogger;

/**
 * Invalida el QR impreso de un camión y genera uno nuevo (CAT-04),
 * por ejemplo si se dañó, se perdió o se sospecha que lo copiaron.
 */
final readonly class RegenerateTruckQr
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(User $actor, Truck $truck): Truck
    {
        $truck->increment('qr_version');

        $this->audit->record(
            event: 'truck_qr_regenerated',
            description: 'Generó un QR nuevo para el camión '.$truck->economic_number.'; el anterior ya no es válido',
            causer: $actor,
            subject: $truck,
            properties: ['qr_version' => $truck->qr_version],
            log: AuditLogger::CATALOGS,
        );

        return $truck;
    }
}
