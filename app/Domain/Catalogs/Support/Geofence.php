<?php

declare(strict_types=1);

namespace App\Domain\Catalogs\Support;

/**
 * Operaciones sobre la geocerca de un sitio (CAT-02).
 *
 * La geocerca es un polígono guardado como lista de pares [lat, lng].
 * La captura (CAP) la usará para alertar si un acarreo se registró
 * fuera del sitio.
 */
final class Geofence
{
    /**
     * Indica si un punto está dentro del polígono (algoritmo de rayo).
     *
     * @param  list<array{0: float|int, 1: float|int}>  $polygon  Vértices [lat, lng], al menos 3.
     */
    public static function contains(array $polygon, float $lat, float $lng): bool
    {
        $count = count($polygon);

        if ($count < 3) {
            return false;
        }

        $inside = false;

        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            [$latI, $lngI] = [(float) $polygon[$i][0], (float) $polygon[$i][1]];
            [$latJ, $lngJ] = [(float) $polygon[$j][0], (float) $polygon[$j][1]];

            $crosses = ($lngI > $lng) !== ($lngJ > $lng)
                && $lat < ($latJ - $latI) * ($lng - $lngI) / ($lngJ - $lngI) + $latI;

            if ($crosses) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }
}
