<?php

declare(strict_types=1);

namespace App\Domain\Settlements\Actions;

use App\Domain\Settlements\Models\Rate;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Crea o actualiza una tarifa (COR-01) y la registra en la bitácora.
 *
 * Rechaza dos tarifas activas con las mismas dimensiones y vigencias que se
 * enciman: el acarreo no sabría cuál le toca. Para cambiar un precio a partir
 * de una fecha se cierra la vigencia de la anterior y se crea otra.
 */
final readonly class SaveRate
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  User  $actor  Quien hace el cambio.
     * @param  array<string, mixed>  $data  Datos validados por RateRequest.
     * @param  Rate|null  $rate  Tarifa a actualizar; nula para crear.
     *
     * @throws ValidationException Si se encima con otra tarifa activa igual.
     */
    public function handle(User $actor, array $data, ?Rate $rate = null): Rate
    {
        return DB::transaction(function () use ($actor, $data, $rate): Rate {
            $creating = $rate === null;
            $rate ??= new Rate;
            $rate->fill($data);

            if ($rate->is_active && $this->overlaps($rate)) {
                throw ValidationException::withMessages([
                    'valid_from' => 'Ya hay una tarifa activa con la misma ruta, sitio, transportista y material en esas fechas. Cierra la vigencia de la anterior o cambia las fechas.',
                ]);
            }

            $changed = $creating ? array_keys($data) : array_keys($rate->getDirty());
            $rate->save();

            $this->audit->record(
                event: $creating ? 'rate_created' : 'rate_updated',
                description: ($creating ? 'Creó' : 'Actualizó').' una tarifa de $'.$rate->price.' '.mb_strtolower($rate->unit->label()),
                causer: $actor,
                subject: $rate,
                properties: ['fields' => $changed, 'price' => $rate->price, 'unit' => $rate->unit->value],
                log: AuditLogger::SETTLEMENTS,
            );

            return $rate;
        });
    }

    /**
     * ¿Hay otra tarifa activa con las mismas dimensiones y vigencia encimada?
     */
    private function overlaps(Rate $rate): bool
    {
        $query = Rate::query()->where('is_active', true);

        if ($rate->exists) {
            $query->whereKeyNot($rate->id);
        }

        foreach (Rate::DIMENSIONS as $column) {
            $value = $rate->getAttribute($column);
            if ($value === null) {
                $query->whereNull($column);
            } else {
                $query->where($column, $value);
            }
        }

        // [a, b] y [c, d] se enciman si a <= d y c <= b (nulo = sin fin).
        if ($rate->valid_to !== null) {
            $query->whereDate('valid_from', '<=', $rate->valid_to->toDateString());
        }

        $query->where(fn ($open) => $open->whereNull('valid_to')
            ->orWhereDate('valid_to', '>=', $rate->valid_from->toDateString()));

        return $query->exists();
    }
}
