<?php

declare(strict_types=1);

namespace App\Support\Audit;

use App\Domain\Audit\Models\AuditEntry;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Spatie\Activitylog\Contracts\Activity;

/**
 * Único punto para escribir en la bitácora de auditoría (AUD-01, SEG-10).
 *
 * Toma el cliente del usuario que causa el evento (o del cliente activo si
 * no hay usuario) y la IP de la petición.
 */
final class AuditLogger
{
    public const string SECURITY = 'security';

    /** Altas y cambios en catálogos (sitios, camiones, transportistas...). */
    public const string CATALOGS = 'catalogs';

    /** Alta, vinculación y revocación de dispositivos de captura. */
    public const string DEVICES = 'devices';

    /** Descargas de información (Excel, PDF). */
    public const string EXPORTS = 'exports';

    /** Tarifas, cortes y pagos. */
    public const string SETTLEMENTS = 'settlements';

    /** Plan, pagos con Stripe y créditos (COM-03). */
    public const string BILLING = 'billing';

    public function __construct(
        private readonly TenantContext $context,
        private readonly Request $request,
    ) {}

    /**
     * Registra un evento.
     *
     * @param  string  $event  Clave corta en inglés: login, login_failed, role_assigned…
     * @param  string  $description  Descripción en español para el administrador.
     * @param  User|null  $causer  Quién lo hizo; null si es anónimo o del sistema.
     * @param  Model|null  $subject  Sobre qué registro ocurrió.
     * @param  array<string, mixed>  $properties  Datos adicionales (nunca contraseñas ni tokens).
     * @param  int|null  $tenantId  Cliente; por omisión, el del causante o el activo.
     */
    public function record(
        string $event,
        string $description,
        ?User $causer = null,
        ?Model $subject = null,
        array $properties = [],
        ?int $tenantId = null,
        string $log = self::SECURITY,
    ): void {
        if ($tenantId === null && $causer !== null) {
            $tenantId = $causer->tenant_id;
        }
        $tenantId ??= $this->context->id();
        $ip = $this->request->ip();

        $logger = activity($log)
            ->event($event)
            ->withProperties($properties)
            ->tap(function (Activity $activity) use ($tenantId, $ip): void {
                /** @var AuditEntry $activity */
                $activity->tenant_id = $tenantId;
                $activity->ip_address = $ip;
            });

        if ($causer !== null) {
            $logger->causedBy($causer);
        } else {
            $logger->causedByAnonymous();
        }

        if ($subject !== null) {
            $logger->performedOn($subject);
        }

        $logger->log($description);
    }
}
