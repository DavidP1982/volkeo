<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Actions;

use App\Domain\Catalogs\Models\HaulRoute;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Crea o actualiza la ruta del cliente activo y lo registra en la bitácora.
 */
final readonly class SaveHaulRoute
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  User  $actor  Quien hace el cambio, para la bitácora.
     * @param  array<string, mixed>  $data  Datos ya validados por el Form Request.
     * @param  HaulRoute|null  $route  Registro a actualizar; nulo para crear uno nuevo.
     */
    public function handle(User $actor, array $data, ?HaulRoute $route = null): HaulRoute
    {
        return DB::transaction(function () use ($actor, $data, $route): HaulRoute {
            $creating = $route === null;
            $route ??= new HaulRoute;
            $route->fill($data)->save();

            $this->audit->record(
                event: $creating ? 'route_created' : 'route_updated',
                description: ($creating ? 'Creó ' : 'Actualizó ').'la ruta "'.$route->load(['origin', 'destination'])->label().'"',
                causer: $actor,
                subject: $route,
                properties: ['fields' => array_keys($creating ? $data : $route->getChanges())],
                log: AuditLogger::CATALOGS,
            );

            return $route;
        });
    }
}
