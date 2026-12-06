<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Actions;

use App\Domain\Catalogs\Models\Truck;
use App\Domain\Hauls\Enums\HaulFlag;
use App\Domain\Hauls\Exceptions\HaulLockedException;
use App\Domain\Hauls\Models\Haul;
use App\Domain\Hauls\Models\HaulEvent;
use App\Domain\Hauls\Support\Volume;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Corrige los datos de un acarreo con motivo (ACA-03).
 *
 * El acarreo guarda los valores vigentes; lo capturado en campo sigue
 * intacto en el renglón "created" del historial y cada corrección deja su
 * antes, después y motivo (ADR 0008). Si cambia el camión, se toman su
 * transportista, chofer y capacidad actuales y se recalcula el volumen.
 */
final readonly class CorrectHaul
{
    /** Campos que se pueden corregir. */
    public const array FIELDS = ['truck_id', 'material_id', 'route_id', 'direction', 'fill_percentage'];

    /**
     * @param  array<string, mixed>  $changes  Valores validados por CorrectHaulRequest.
     * @param  string  $reason  Motivo obligatorio.
     * @return bool Falso si no había nada que cambiar.
     *
     * @throws HaulLockedException Si el acarreo ya está en un corte.
     */
    public function handle(User $actor, Haul $haul, array $changes, string $reason): bool
    {
        return DB::transaction(function () use ($actor, $haul, $changes, $reason): bool {
            $haul = Haul::query()->lockForUpdate()->findOrFail($haul->id);

            if ($haul->settlement_id !== null) {
                throw HaulLockedException::inSettlement();
            }

            $tracked = ['truck_id', 'carrier_id', 'driver_id', 'material_id', 'route_id', 'direction', 'capacity', 'fill_percentage', 'volume', 'flags'];
            $before = $this->snapshot($haul, $tracked);

            $haul->forceFill(array_intersect_key($changes, array_flip(self::FIELDS)));

            if ($haul->isDirty('truck_id') && $haul->truck_id !== null) {
                $truck = Truck::query()->findOrFail($haul->truck_id);
                $haul->carrier_id = $truck->carrier_id;
                $haul->driver_id = $truck->driver_id;
                $haul->capacity = $truck->effectiveCapacity();
                $haul->flags = array_values(array_diff($haul->flags ?? [], [HaulFlag::UnknownTag->value])) ?: null;
            }

            $haul->fill_percentage = number_format((float) $haul->fill_percentage, 2, '.', '');
            $haul->volume = $haul->capacity === null ? null : Volume::of($haul->capacity, $haul->fill_percentage);

            if (! $haul->isDirty()) {
                return false;
            }

            $haul->save();
            $after = $this->snapshot($haul, $tracked);
            $changed = array_keys(array_diff_assoc(array_map('json_encode', $after), array_map('json_encode', $before)));

            HaulEvent::log(
                $haul,
                HaulEvent::CORRECTED,
                $actor,
                array_intersect_key($before, array_flip($changed)),
                array_intersect_key($after, array_flip($changed)),
                $reason,
            );

            return true;
        });
    }

    /**
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    private function snapshot(Haul $haul, array $fields): array
    {
        $values = [];

        foreach ($fields as $field) {
            $value = $haul->getAttribute($field);
            $values[$field] = $value instanceof \BackedEnum ? $value->value : $value;
        }

        return $values;
    }
}
