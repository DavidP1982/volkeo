<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Actions;

use App\Domain\Catalogs\Models\Carrier;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Crea o actualiza el transportista del cliente activo y lo registra en la bitácora.
 */
final readonly class SaveCarrier
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  User  $actor  Quien hace el cambio, para la bitácora.
     * @param  array<string, mixed>  $data  Datos ya validados por el Form Request.
     * @param  Carrier|null  $carrier  Registro a actualizar; nulo para crear uno nuevo.
     */
    public function handle(User $actor, array $data, ?Carrier $carrier = null): Carrier
    {
        return DB::transaction(function () use ($actor, $data, $carrier): Carrier {
            $creating = $carrier === null;
            $carrier ??= new Carrier;
            $carrier->fill($data)->save();

            $this->audit->record(
                event: $creating ? 'carrier_created' : 'carrier_updated',
                description: ($creating ? 'Creó ' : 'Actualizó ').'el transportista "'.$carrier->name.'"',
                causer: $actor,
                subject: $carrier,
                properties: ['fields' => array_keys($creating ? $data : $carrier->getChanges())],
                log: AuditLogger::CATALOGS,
            );

            return $carrier;
        });
    }
}
