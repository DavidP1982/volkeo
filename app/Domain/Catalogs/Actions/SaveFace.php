<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Actions;

use App\Domain\Catalogs\Models\Face;
use App\Domain\Catalogs\Models\Site;
use App\Models\User;
use App\Support\Audit\AuditLogger;

/**
 * Agrega un frente a un sitio, o lo renombra / desactiva (CAT-01).
 */
final readonly class SaveFace
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  User  $actor  Quien hace el cambio, para la bitácora.
     * @param  Site  $site  Sitio al que pertenece el frente.
     * @param  array<string, mixed>  $data  Datos ya validados por el Form Request.
     * @param  Face|null  $face  Frente a actualizar; nulo para crear uno nuevo.
     */
    public function handle(User $actor, Site $site, array $data, ?Face $face = null): Face
    {
        $creating = $face === null;
        $face ??= new Face;
        $face->site()->associate($site);
        $face->fill($data)->save();

        $this->audit->record(
            event: $creating ? 'face_created' : 'face_updated',
            description: ($creating ? 'Agregó ' : 'Actualizó ').'el frente "'.$face->name.'" en '.$site->name,
            causer: $actor,
            subject: $face,
            log: AuditLogger::CATALOGS,
        );

        return $face;
    }
}
