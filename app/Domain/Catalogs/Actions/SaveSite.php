<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Actions;

use App\Domain\Catalogs\Models\Site;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Crea o actualiza el sitio del cliente activo y lo registra en la bitácora.
 */
final readonly class SaveSite
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  User  $actor  Quien hace el cambio, para la bitácora.
     * @param  array<string, mixed>  $data  Datos ya validados por el Form Request.
     * @param  Site|null  $site  Registro a actualizar; nulo para crear uno nuevo.
     */
    public function handle(User $actor, array $data, ?Site $site = null): Site
    {
        return DB::transaction(function () use ($actor, $data, $site): Site {
            $creating = $site === null;
            $site ??= new Site;
            $site->fill($data)->save();

            $this->audit->record(
                event: $creating ? 'site_created' : 'site_updated',
                description: ($creating ? 'Creó ' : 'Actualizó ').'el sitio "'.$site->name.'"',
                causer: $actor,
                subject: $site,
                properties: ['fields' => array_keys($creating ? $data : $site->getChanges())],
                log: AuditLogger::CATALOGS,
            );

            return $site;
        });
    }
}
