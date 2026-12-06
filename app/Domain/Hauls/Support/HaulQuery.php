<?php

declare(strict_types=1);

namespace App\Domain\Hauls\Support;

use App\Domain\Hauls\Models\Haul;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Consulta de acarreos con los filtros del listado (ACA-01), compartida por
 * la pantalla y las exportaciones (ACA-04) para que siempre coincidan.
 */
final class HaulQuery
{
    /**
     * Acarreos que $user puede ver y que cumplen los filtros.
     *
     * @param  array<string, mixed>  $filters  Validados por HaulFilterRequest (from y to en Y-m-d).
     * @param  string  $timezone  Zona del cliente: los días se cuentan en su hora local.
     * @return Builder<Haul>
     */
    public static function filtered(User $user, array $filters, string $timezone): Builder
    {
        $from = CarbonImmutable::createFromFormat('Y-m-d', (string) $filters['from'], $timezone)?->startOfDay()->utc();
        $to = CarbonImmutable::createFromFormat('Y-m-d', (string) $filters['to'], $timezone)?->endOfDay()->utc();

        $query = HaulVisibility::apply(Haul::query(), $user)
            ->whereBetween('occurred_at', [$from, $to]);

        foreach (['site_id', 'truck_id', 'carrier_id', 'material_id', 'status'] as $field) {
            if (isset($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if (isset($filters['flag'])) {
            $query->whereJsonContains('flags', $filters['flag']);
        }

        return $query;
    }
}
