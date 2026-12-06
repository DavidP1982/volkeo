<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Actions;

use App\Domain\Catalogs\Models\Driver;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Crea o actualiza el chofer del cliente activo y lo registra en la bitácora.
 */
final readonly class SaveDriver
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  User  $actor  Quien hace el cambio, para la bitácora.
     * @param  array<string, mixed>  $data  Datos ya validados por el Form Request.
     * @param  Driver|null  $driver  Registro a actualizar; nulo para crear uno nuevo.
     */
    public function handle(User $actor, array $data, ?Driver $driver = null): Driver
    {
        return DB::transaction(function () use ($actor, $data, $driver): Driver {
            $creating = $driver === null;
            $driver ??= new Driver;
            $driver->fill($data)->save();

            $this->audit->record(
                event: $creating ? 'driver_created' : 'driver_updated',
                description: ($creating ? 'Creó ' : 'Actualizó ').'el chofer "'.$driver->name.'"',
                causer: $actor,
                subject: $driver,
                properties: ['fields' => array_keys($creating ? $data : $driver->getChanges())],
                log: AuditLogger::CATALOGS,
            );

            return $driver;
        });
    }
}
