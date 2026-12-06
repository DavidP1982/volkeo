<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Actions;

use App\Domain\Catalogs\Models\Material;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Crea o actualiza el material del cliente activo y lo registra en la bitácora.
 */
final readonly class SaveMaterial
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  User  $actor  Quien hace el cambio, para la bitácora.
     * @param  array<string, mixed>  $data  Datos ya validados por el Form Request.
     * @param  Material|null  $material  Registro a actualizar; nulo para crear uno nuevo.
     */
    public function handle(User $actor, array $data, ?Material $material = null): Material
    {
        return DB::transaction(function () use ($actor, $data, $material): Material {
            $creating = $material === null;
            $material ??= new Material;
            $material->fill($data)->save();

            $this->audit->record(
                event: $creating ? 'material_created' : 'material_updated',
                description: ($creating ? 'Creó ' : 'Actualizó ').'el material "'.$material->name.'"',
                causer: $actor,
                subject: $material,
                properties: ['fields' => array_keys($creating ? $data : $material->getChanges())],
                log: AuditLogger::CATALOGS,
            );

            return $material;
        });
    }
}
