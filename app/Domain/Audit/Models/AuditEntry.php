<?php

declare(strict_types=1);

namespace App\Domain\Audit\Models;

use App\Domain\Tenants\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;
use Spatie\Activitylog\Models\Activity;

/**
 * Un evento de la bitácora de auditoría (AUD-01, SEG-10).
 *
 * Es inmutable: una vez escrito no se edita ni se borra desde la aplicación.
 * Solo la limpieza programada de spatie (después de 2 años) elimina registros.
 *
 * No usa BelongsToTenant porque hay eventos sin cliente (usuarios de
 * plataforma, intentos fallidos con correos inexistentes). Para mostrarla a
 * un cliente usa siempre el scope forTenant().
 *
 * @property int $id
 * @property int|null $tenant_id
 * @property string|null $ip_address
 */
class AuditEntry extends Activity
{
    protected $table = 'activity_log';

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('La bitácora de auditoría no se puede modificar.');
        });

        static::deleting(function (): void {
            throw new LogicException('La bitácora de auditoría no se puede borrar.');
        });
    }

    /**
     * Limita la consulta a los eventos de un cliente.
     *
     * @param  Builder<AuditEntry>  $query
     * @return Builder<AuditEntry>
     */
    public function scopeForTenant(Builder $query, Tenant $tenant): Builder
    {
        return $query->where('tenant_id', $tenant->id);
    }

    /**
     * Cliente al que pertenece el evento.
     *
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
